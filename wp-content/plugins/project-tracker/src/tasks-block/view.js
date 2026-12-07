/**
 * @typedef {Object} Task
 * @property {string} title
 * @property {string} details
 * @property {boolean} completed
 * @property {string} priority
 */

const taskLists = document.querySelectorAll(
	'.wp-block-project-tracker-tasks-block[data-tasks]'
);
let taskListInstance = 0;

taskLists.forEach((taskList) => {
	const instanceId = taskListInstance++; //used to differentiate between multiple task lists on same page
	const status = taskList.querySelector('.task-status');
	let savedTasks;

	try {
		savedTasks = JSON.parse(taskList.dataset.tasks);
	} catch {
		status.textContent = 'Could not load tasks. Please refresh the page.';
		status.hidden = false;
		status.classList.add('is-error');
		return;
	}

	if (!Array.isArray(savedTasks)) {
		status.textContent = 'Could not load tasks. Please refresh the page.';
		status.hidden = false;
		status.classList.add('is-error');
		return;
	}

	//data-rest-url is only present if user can edit tasks
	const canEdit = Boolean(taskList.dataset.restUrl);
	const taskItems = taskList.querySelector('.task-items');
	const actions = taskList.querySelector('.task-list-actions');
	let draftTasks = null;
	let isEditing = false;
	let isSaving = false;
	let statusTimeout;

	//helper function to display status messages related to getting or saving tasks. Only visible when ther is a message.
	const showStatus = (message, isError = false) => {
		window.clearTimeout(statusTimeout);
		statusTimeout = undefined;
		status.textContent = message;
		status.hidden = !message;
		status.classList.toggle('is-error', isError);
	};

	//helper function to show a status message temporarily for a specified duration (default 3 seconds)
	const showStatusTemporarily = (message, duration = 3000) => {
		showStatus(message);
		statusTimeout = window.setTimeout(() => {
			statusTimeout = undefined;
			showStatus('');
		}, duration);
	};

	//controls visibility of edit/add/save/cancel buttons based on if user is editing and disables buttons while saving
	const setActionVisibility = () => {
		if (!actions) {
			return;
		}

		actions.querySelector('[data-action="edit"]').hidden = isEditing;
		actions.querySelector('[data-action="add"]').hidden = !isEditing;
		actions.querySelector('[data-action="save"]').hidden = !isEditing;
		actions.querySelector('[data-action="cancel"]').hidden = !isEditing;
		actions.querySelectorAll('button').forEach((button) => {
			button.disabled = isSaving;
		});
	};

	//helper function to create a new DOM element with a class and optional text content
	const createElement = (tag, className, text = '') => {
		const element = document.createElement(tag);
		element.className = className;
		element.textContent = text;
		return element;
	};

	/**
	 * Rebuilds visible tasks for current editing mode and state. If editing, it will render input fields for each 
	 * task. If not editing, it will render task titles as buttons that toggle visibility of task details.
	 * @param {Task[]} tasks - The list of tasks to render.
	 * @return {void}
	 */
	const renderTasks = (tasks) => {
		taskItems.replaceChildren(); //clears existing tasks before rendering new ones

		//re-order tasks such that completed tasks are at the bottom of the list. Saved tasks maintain original order.
		const tasksForDisplay = tasks
			.map((task, originalIndex) => ({ task, originalIndex }))
			.sort(
				(a, b) =>
					Number(Boolean(a.task.completed)) -
					Number(Boolean(b.task.completed))
			);

		tasksForDisplay.forEach(  ({ task, originalIndex }) => {
 
			//creates basic structure of tasks (div with heading/title, details, and checkbox for completion).
			const item = createElement('div', 'task-item');
			item.dataset.taskIndex = originalIndex; //store original index so checkbox changes update correct task.
			const heading = createElement('div', 'task-heading');
			const checkbox = document.createElement('input');
			checkbox.className = 'task-completed';
			checkbox.type = 'checkbox';
			checkbox.checked = Boolean(task.completed);
			checkbox.disabled = !canEdit || isSaving;

			//if editing, render input fields & remove button for each task.
			if (isEditing) {
				const title = document.createElement('input');
				title.className = 'task-title-input';
				title.classList.toggle(
					'task-marked-complete',
					Boolean(task.completed)
				);
				title.type = 'text';
				title.value = task.title || '';
				title.placeholder = 'Task title';
				title.setAttribute('aria-label', `Task ${originalIndex + 1} title`);
				title.disabled = isSaving;

				const priority = document.createElement('select');
				priority.className = 'task-priority-select';
				priority.disabled = isSaving;
				priority.setAttribute('aria-label', `Task ${originalIndex + 1} priority`);
				priority.options.add(new Option('Select Priority', ''));
				priority.options.add(new Option('Low Priority', 'low'));
				priority.options.add(new Option('Medium Priority', 'medium'));
				priority.options.add(new Option('High Priority', 'high'));
				
				priority.value = task.priority || '';

				const details = document.createElement('textarea');
				details.className = 'task-details-input';
				details.value = task.details || '';
				details.placeholder = 'Task details';
				details.disabled = isSaving;
				details.setAttribute(
					'aria-label',
					`Task ${originalIndex + 1} details`
				);

				const removeButton = createElement(
					'button',
					'task-action task-remove',
					'Delete'
				);
				removeButton.type = 'button';
				removeButton.dataset.action = 'remove';
				removeButton.disabled = isSaving;

				heading.append(checkbox, title, priority);
				item.append(heading, details, removeButton);
			} else {
				//if not editing, render task title as a button that toggles visibility of task details.
				const taskId = `project-task-${instanceId}-${originalIndex}`;
				checkbox.id = taskId;
				const title = createElement('button', 'task-toggle');
				title.type = 'button';
				title.setAttribute('aria-expanded', 'false');
				title.setAttribute('aria-controls', `${taskId}-details`);
				const titleText = createElement(
					'span',
					'task-title',
					task.title || ''
				);
				titleText.classList.toggle(
					'task-marked-complete',
					Boolean(task.completed)
				);
				title.append(titleText);

				const priority = createElement(
					'p', 
					'task-priority', 
					task.priority || '');
				if(!task.completed) { //only color code priority if task is not completed
					priority.classList.add(`task-priority__${task.priority || 'none'}`);
				}
				const details = createElement(
					'p',
					'task-details',
					task.details || ''
				);
				details.id = `${taskId}-details`;
				details.hidden = true;

				heading.append(checkbox, title, priority);
				item.append(heading, details);
			}

			taskItems.append(item);
		});

		//re-render action buttons based on current mode and state.
		setActionVisibility();
	};

	/**
	 * Saves the provided tasks to the WordPress server.
	 * @param {Task[]} tasks Tasks to save.
	 * @returns {Promise<boolean>} Resolves true if save is successful, false otherwise.
	 */
	const saveTasks = async (tasks) => {
		if (!canEdit || isSaving) {
			return false;
		}

		// Set saving state and show status message
		isSaving = true;
		showStatus('Saving…');
		renderTasks(isEditing ? draftTasks : savedTasks);

		// Send the tasks to the server via REST API and handle response accordingly
		try {
			const response = await fetch(taskList.dataset.restUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': taskList.dataset.restNonce,
				},
				body: JSON.stringify({
					meta: {
						tasks,
					},
				}),
			});
			const result = await response.json();

			if (!response.ok) {
				throw new Error(
					result.message || 'The task list could not be saved.'
				);
			}

			savedTasks = Array.isArray(result.meta?.tasks)
				? result.meta.tasks
				: tasks;
			return true;
		} catch (error) {
			showStatus(error.message, true);
			return false;
		} finally {
			isSaving = false;
		}
	};

	renderTasks(savedTasks);

	// Event listener for handling clicks on action buttons (edit, add, save, cancel) 
	// and task toggles inside the task list container using event delegation.
	taskList.addEventListener('click', async (event) => {
		const target = event.target;
		const actionButton = target.closest('[data-action]');

		if (actionButton && actions?.contains(actionButton)) {
			const action = actionButton.dataset.action;

			if (action === 'edit') {
				//copy saved tasks to draft tasks, set editing mode & render editable fields.
				draftTasks = savedTasks.map((task) => ({ ...task }));
				isEditing = true;
				showStatus('');
				renderTasks(draftTasks);
			} else if (action === 'add') {
				//add new blank task to draft tasks, and re-render editable fields.
				draftTasks.push({
					title: '',
					details: '',
					completed: false,
					priority: 'low',
				});
				renderTasks(draftTasks);
			} else if (action === 'cancel') {
				//clear draft tasks, exit editing mode & render saved tasks.
				draftTasks = null;
				isEditing = false;
				showStatus('');
				renderTasks(savedTasks);
			} else if (action === 'save') {
				//save draft tasks to server, and if successful, clear draft tasks, exit editing mode & re-render 
				// saved tasks. On failure, re-render draft tasks to allow user to try again.
				const wasSaved = await saveTasks(draftTasks);
				if (wasSaved) {
					draftTasks = null;
					isEditing = false;
					showStatus('Tasks saved.');
					renderTasks(savedTasks);
				} else {
					renderTasks(draftTasks);
				}
			}
			return; //stops further processing of the click event if an action button was clicked
		}

		//remove clicked task from draft tasks to delete it
		const removeButton = target.closest('[data-action="remove"]');
		if (removeButton && isEditing) {
			const item = removeButton.closest('.task-item');
			draftTasks.splice(Number(item.dataset.taskIndex), 1);
			renderTasks(draftTasks);
			return;
		}

		//toggle visibility of task details when task title button is clicked
		const titleButton = target.closest('.task-toggle');
		if (titleButton) {
			const details = titleButton
				.closest('.task-item')
				.querySelector('.task-details');
			const expanded =
				titleButton.getAttribute('aria-expanded') === 'true';
			titleButton.setAttribute('aria-expanded', String(!expanded));
			details.hidden = expanded;
		}
	});

	// Event listener for handling input in editing mode. Updates the draft tasks array with the new values 
	// as the user types. Edits will remain a draft until 'save' is clicked. 
	taskList.addEventListener('input', (event) => {
		if (!isEditing) {
			return;
		}

		const item = event.target.closest('.task-item');
		if (!item) {
			return;
		}

		const index = Number(item.dataset.taskIndex);
		if (event.target.matches('.task-title-input')) {
			draftTasks[index].title = event.target.value;
		} else if (event.target.matches('.task-details-input')) {
			draftTasks[index].details = event.target.value;
		} else if (event.target.matches('.task-priority-select')) {
			draftTasks[index].priority = event.target.value;
		}
	});

	// Event listener for handling changes to the task completion checkboxes. If user is editing, updates draft
	// tasks array & changes are saved when user clicks 'save'. If user is not editing, immediately save the
	// change to the server and re-render tasks based on the result.
	taskList.addEventListener('change', async (event) => {
		if (!event.target.matches('.task-completed')) {
			return;
		}

		const item = event.target.closest('.task-item');
		const index = Number(item.dataset.taskIndex);
		if (isEditing) {
			draftTasks[index].completed = event.target.checked;
			item
				.querySelector('.task-title-input')
				.classList.toggle(
					'task-marked-complete',
					event.target.checked
				);
		} else {
			const tasks = savedTasks.map((task) => ({ ...task }));
			tasks[index].completed = event.target.checked;
			const wasSaved = await saveTasks(tasks);
			if (wasSaved) {
				renderTasks(savedTasks);
				showStatusTemporarily('Task completion saved.');
			} else {
				renderTasks(savedTasks);
			}
		}
	});
});
