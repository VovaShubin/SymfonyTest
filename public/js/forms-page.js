function $(selector, root = document) {
  return root.querySelector(selector);
}

function clearErrors(form) {
  form.querySelectorAll("[data-error-for]").forEach((el) => (el.textContent = ""));
  form.querySelectorAll("[data-form-error-for]").forEach((el) => (el.textContent = ""));
}

function setFieldError(form, field, messages) {
  const el = form.querySelector(`[data-error-for="${field}"]`);
  if (!el) return;
  el.textContent = Array.isArray(messages) ? messages.join("\n") : String(messages || "");
}

function setFormError(form, key, message) {
  const el = form.querySelector(`[data-form-error-for="${key}"]`);
  if (!el) return;
  el.textContent = message || "";
}

function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function isValidPhone(phone) {
  return /^\+?[0-9\s\-\(\)]{7,30}$/.test(phone);
}

async function submitForm(form, { validate, onSuccess, formErrorKey }) {
  clearErrors(form);

  const errors = validate();
  if (Object.keys(errors).length) {
    Object.entries(errors).forEach(([field, messages]) => setFieldError(form, field, messages));
    return;
  }

  const btn = form.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;

  try {
    const res = await fetch(form.action, {
      method: "POST",
      body: new FormData(form),
      headers: { "X-Requested-With": "XMLHttpRequest" },
    });

    const payload = await res.json().catch(() => null);

    if (!payload || payload.ok !== true) {
      if (payload && payload.errors) {
        Object.entries(payload.errors).forEach(([field, messages]) => setFieldError(form, field, messages));
      } else if (payload && payload.message) {
        setFormError(form, formErrorKey, payload.message);
      } else {
        setFormError(form, formErrorKey, "Ошибка отправки формы");
      }
      return;
    }

    onSuccess(payload);
  } catch (e) {
    setFormError(form, formErrorKey, "Сетевая ошибка");
  } finally {
    if (btn) btn.disabled = false;
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const registerForm = $("#register-form");
  const feedbackForm = $("#feedback-form");

  if (registerForm) {
    registerForm.addEventListener("submit", (e) => {
      e.preventDefault();

      submitForm(registerForm, {
        formErrorKey: "register",
        validate: () => {
          const name = String(registerForm.name?.value || "").trim();
          const email = String(registerForm.email?.value || "").trim();
          const phone = String(registerForm.phone?.value || "").trim();
          const password = String(registerForm.password?.value || "");
          const passwordRepeat = String(registerForm.passwordRepeat?.value || "");

          const errors = {};
          if (name.length < 2) errors.name = ["Имя: минимум 2 символа"];
          if (!isValidEmail(email)) errors.email = ["Некорректный email"];
          if (!isValidPhone(phone)) errors.phone = ["Некорректный телефон"];
          if (password.length < 6) errors.password = ["Пароль: минимум 6 символов"];
          if (passwordRepeat !== password) errors.passwordRepeat = ["Пароли не совпадают"];

          return errors;
        },
        onSuccess: (payload) => {
          const list = $("#registered-list");
          if (list && payload.user) {
            const first = list.querySelector("li.muted");
            if (first) first.remove();

            const li = document.createElement("li");
            const strong = document.createElement("strong");
            strong.textContent = payload.user.name;
            li.appendChild(strong);
            li.appendChild(document.createTextNode(` — ${payload.user.email} — ${payload.user.phone}`));
            list.prepend(li);
          }

          registerForm.name.value = "";
          registerForm.email.value = "";
          registerForm.phone.value = "";
          registerForm.password.value = "";
          registerForm.passwordRepeat.value = "";
        },
      });
    });
  }

  if (feedbackForm) {
    feedbackForm.addEventListener("submit", (e) => {
      e.preventDefault();

      submitForm(feedbackForm, {
        formErrorKey: "feedback",
        validate: () => {
          const email = String(feedbackForm.email?.value || "").trim();
          const message = String(feedbackForm.message?.value || "").trim();

          const errors = {};
          if (!isValidEmail(email)) errors.email = ["Некорректный email"];
          if (message.length < 5) errors.message = ["Сообщение: минимум 5 символов"];

          return errors;
        },
        onSuccess: (payload) => {
          const list = $("#feedback-list");
          if (list && payload.feedback) {
            const first = list.querySelector("li.muted");
            if (first) first.remove();

            const li = document.createElement("li");

            const strong = document.createElement("strong");
            strong.textContent = payload.feedback.author;
            li.appendChild(strong);

            const div = document.createElement("div");
            div.className = "message";
            div.textContent = payload.feedback.message;
            li.appendChild(div);

            list.prepend(li);
          }

          feedbackForm.message.value = "";
        },
      });
    });
  }
});

