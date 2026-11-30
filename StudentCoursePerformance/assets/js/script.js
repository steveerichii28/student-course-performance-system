document.addEventListener('DOMContentLoaded', function () {
    var menuToggle = document.querySelector('[data-menu-toggle]');
    var sidebar = document.querySelector('[data-sidebar]');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    var enrollmentSelect = document.querySelector('[data-enrollment-select]');
    var assessmentSelect = document.querySelector('[data-assessment-select]');
    if (enrollmentSelect && assessmentSelect) {
        var filterAssessments = function () {
            var course = enrollmentSelect.options[enrollmentSelect.selectedIndex].getAttribute('data-course');
            Array.prototype.forEach.call(assessmentSelect.options, function (option) {
                option.hidden = Boolean(course && option.value && option.getAttribute('data-course') !== course);
            });
            if (assessmentSelect.selectedOptions.length && assessmentSelect.selectedOptions[0].hidden) {
                assessmentSelect.value = '';
            }
        };
        enrollmentSelect.addEventListener('change', filterAssessments);
        filterAssessments();
    }

    var printButton = document.querySelector('[data-print]');
    if (printButton) {
        printButton.addEventListener('click', function () {
            window.print();
        });
    }
});
