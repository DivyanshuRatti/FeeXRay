(() => {
    const form = document.getElementById('signup-form');
    const { name, email, password, confirm } = form.elements;

    form.addEventListener('input', ({ target }) => {
        target.setCustomValidity('');
        if (target === password) {
            confirm.setCustomValidity('');
        }
    });

    form.addEventListener('submit', (event) => {
        const fullName = name.value.trim();
        let nameError = '';
        if (!fullName) {
            nameError = 'Please enter your name.';
        } else if (Array.from(fullName).length > 100) {
            nameError = 'Name must be 100 characters or less.';
        }
        name.setCustomValidity(nameError);

        const address = email.value;
        const invalidEmail = address && (address.length > 255 || !/@[^@]+\.[^@]+$/.test(address));
        email.setCustomValidity(invalidEmail ? 'Please enter a valid email.' : '');

        const hasPasswordRequirements = /[A-Z]/.test(password.value)
            && /[a-z]/.test(password.value)
            && /[0-9]/.test(password.value);
        const invalidPassword = password.value
            && (password.value.length < password.minLength || !hasPasswordRequirements);
        password.setCustomValidity(invalidPassword
            ? 'Use at least 8 characters, including uppercase, lowercase and a number.'
            : '');

        const passwordsDiffer = confirm.value && password.value !== confirm.value;
        confirm.setCustomValidity(passwordsDiffer ? 'Passwords do not match.' : '');

        if (!form.reportValidity()) {
            event.preventDefault();
        }
    });

    // Run custom checks before asking the browser to display any validation errors.
    form.noValidate = true;
})();
