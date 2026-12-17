document.addEventListener("DOMContentLoaded", () => {
    const registerForm = document.getElementById("registerForm");
    const loginForm = document.getElementById("loginForm");
    const roleSelect = document.getElementById("role");
    const roleCodeHint = document.getElementById("roleCodeHint");

    function updateRoleHint() {
        if (!roleSelect || !roleCodeHint) return;
        roleCodeHint.textContent =
            roleSelect.value === "librarian"
                ? "Εισάγετε τον ειδικό κωδικό βιβλιοθηκονόμου (LIBR2026)."
                : "Εισάγετε τον ειδικό κωδικό μέλους (MEMB2026).";
    }

    if (roleSelect) {
        updateRoleHint();
        roleSelect.addEventListener("change", updateRoleHint);
    }

    function showErrors(box, messages) {
        if (!box) return;
        if (messages.length === 0) {
            box.classList.add("hidden");
            box.innerHTML = "";
            return;
        }
        const items = messages.map((msg) => `<li>${escapeHtml(msg)}</li>`).join("");
        box.innerHTML = `<ul>${items}</ul>`;
        box.classList.remove("hidden");
    }

    function escapeHtml(str) {
        return str
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;");
    }

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim());
    }

    if (registerForm) {
        registerForm.addEventListener("submit", (e) => {
            const errors = [];
            const username = document.getElementById("username")?.value.trim() || "";
            const email = document.getElementById("email")?.value.trim() || "";
            const password = document.getElementById("password")?.value || "";
            const role = document.getElementById("role")?.value || "";
            const regCode = document.getElementById("reg_code")?.value.trim() || "";

            if (username.length < 3 || username.length > 50) {
                errors.push("Το username πρέπει να έχει 3 έως 50 χαρακτήρες.");
            }
            if (!isValidEmail(email)) {
                errors.push("Εισάγετε έγκυρη διεύθυνση email.");
            }
            if (password.length < 6) {
                errors.push("Ο κωδικός πρόσβασης πρέπει να έχει τουλάχιστον 6 χαρακτήρες.");
            }
            if (role !== "member" && role !== "librarian") {
                errors.push("Επιλέξτε έγκυρο ρόλο.");
            }
            if (regCode === "") {
                errors.push("Ο ειδικός κωδικός εγγραφής είναι υποχρεωτικός.");
            }

            if (errors.length > 0) {
                e.preventDefault();
                showErrors(document.getElementById("jsFormErrors"), errors);
            }
        });
    }

    if (loginForm) {
        loginForm.addEventListener("submit", (e) => {
            const errors = [];
            const email = document.getElementById("login_email")?.value.trim() || "";
            const password = document.getElementById("login_password")?.value || "";

            if (!isValidEmail(email)) {
                errors.push("Εισάγετε έγκυρο email.");
            }
            if (password === "") {
                errors.push("Εισάγετε κωδικό πρόσβασης.");
            }

            if (errors.length > 0) {
                e.preventDefault();
                showErrors(document.getElementById("jsLoginErrors"), errors);
            }
        });
    }

    const bookForm = document.getElementById("bookForm");
    if (bookForm) {
        bookForm.addEventListener("submit", (e) => {
            const errors = [];
            const title = document.getElementById("title")?.value.trim() || "";
            const author = document.getElementById("author")?.value.trim() || "";
            const isbn = document.getElementById("isbn")?.value.trim() || "";
            const copyCode = document.getElementById("copy_code")?.value.trim() || "";
            const yearRaw = document.getElementById("publication_year")?.value.trim() || "";

            if (title === "") {
                errors.push("Ο τίτλος είναι υποχρεωτικός.");
            }
            if (author === "") {
                errors.push("Ο συγγραφέας είναι υποχρεωτικός.");
            }
            if (isbn === "") {
                errors.push("Το ISBN είναι υποχρεωτικό.");
            }
            if (copyCode === "") {
                errors.push("Ο κωδικός αντιτύπου είναι υποχρεωτικός.");
            }
            if (yearRaw !== "") {
                const year = Number(yearRaw);
                const maxYear = new Date().getFullYear() + 1;
                if (!Number.isInteger(year) || year < 1000 || year > maxYear) {
                    errors.push("Το έτος έκδοσης δεν είναι έγκυρο.");
                }
            }

            if (errors.length > 0) {
                e.preventDefault();
                showErrors(document.getElementById("jsBookErrors"), errors);
            }
        });
    }
});
