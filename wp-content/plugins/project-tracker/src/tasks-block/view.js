if (document.getElementsByClassName('wp-block-project-tracker-tasks-block').length > 0) {
    const taskItems = document.getElementsByClassName('task-item');
    for (const taskItem of taskItems) {
        taskItem.addEventListener('click', () => {
            const details = taskItem.querySelector('.task-details');
            if (details) {
                if (details.style.display === 'none') {
                    details.style.display = 'block';
                } else {
                    details.style.display = 'none';
                }
            }
        });
    }
}