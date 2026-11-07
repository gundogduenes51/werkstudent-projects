document.addEventListener("DOMContentLoaded", function() {

    // Single-Click Button Logik
    document.querySelectorAll('button.single-click').forEach(btn => {
        btn.addEventListener("click", function() {
            // Check if the button is disabled. If so, prevent form submission.
            if (this.disabled) {
                return;
            }
            this.style.pointerEvents = 'none';
            this.style.opacity = '0.6';
            const form = this.closest("form");
            if (form) form.submit();
        });
    });


});