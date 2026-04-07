// ===== Visitor Form Validation (Reusable) =====

class FormValidator {

    constructor(form, rules = {}) {
        this.form = document.querySelector(form);
        this.rules = rules;
        this.errors = {};

        if (!this.form) return;
        this.initialize();
    }

    initialize() {
        this.form.addEventListener('submit', (e) => {
            if (!this.validate()) {
                e.preventDefault();
            }
        });

        this.form.querySelectorAll("input, select, textarea").forEach(field => {
            field.addEventListener("blur", () => this.validateField(field));
        });
    }

    validate() {
        this.errors = {};
        let isValid = true;

        Object.keys(this.rules).forEach(fieldName => {
            let field = this.form.querySelector(`[name="${fieldName}"]`);
            if (!this.validateField(field)) {
                isValid = false;
            }
        });

        return isValid;
    }

    validateField(field) {
        if (!field) return true;

        const name = field.name;
        const value = field.value.trim();
        const fieldRules = this.rules[name] || [];
        let errorMessage = "";

        fieldRules.forEach(rule => {
            if (rule === "required" && value === "") {
                errorMessage = "This field is required";
            }

            if (rule === "mobile" && !/^[0-9]{8,15}$/.test(value)) {
                errorMessage = "Enter valid mobile number";
            }

            if (rule === "number" && isNaN(value)) {
                errorMessage = "Must be a number";
            }

            if (rule.startsWith("min:")) {
                let min = parseInt(rule.split(":")[1]);
                if (parseInt(value) < min) {
                    errorMessage = `Minimum value is ${min}`;
                }
            }

            if (rule.startsWith("max:")) {
                let max = parseInt(rule.split(":")[1]);
                if (parseInt(value) > max) {
                    errorMessage = `Maximum value is ${max}`;
                }
            }
        });

        this.showError(field, errorMessage);
        return errorMessage === "";
    }

    showError(field, message) {

        // Add bootstrap invalid class
        if (message) {
            field.classList.add("is-invalid");
        } else {
            field.classList.remove("is-invalid");
        }

        // Find existing feedback element
        let feedback = field.parentNode.querySelector(".invalid-feedback");

        // If not exists → create it
        if (!feedback) {
            feedback = document.createElement("div");
            feedback.classList.add("invalid-feedback");
            field.parentNode.appendChild(feedback);
        }

        feedback.textContent = message;
    }

}
