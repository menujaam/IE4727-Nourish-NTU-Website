
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('feedback_form');

  // ----- Element references -----
  const nameInput  = document.getElementById('fb_name');
  const emailInput = document.getElementById('fb_email');
  const stallInput = document.getElementById('fb_stall');
  const ratingInputs = document.querySelectorAll('input[name="fb_rating"]');
  const messageInput = document.getElementById('fb_message');

  // Error spans
  const nameError   = document.getElementById('fb_name_err');
  const emailError  = document.getElementById('fb_email_err');
  const ratingError = document.getElementById('fb_rating_err');
  const messageError= document.getElementById('fb_message_err');

  // ----- Helper: Email validation -----
  function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
  }

  // ----- Main validation -----
  function validateFeedback() {
    // Clear all error messages
    nameError.textContent = '';
    emailError.textContent = '';
    ratingError.textContent = '';
    messageError.textContent = '';

    let valid = true;

    // Name
    const name = nameInput.value.trim();
    if (!/^[A-Za-z][A-Za-z .'-]{1,}$/.test(name)) {
      nameError.textContent = "Please enter your full name (letters, spaces, - ' . allowed).";
      valid = false;
    }

    // Email
    const email = emailInput.value.trim();
    if (!isValidEmail(email)) {
      emailError.textContent = "Please enter a valid email address (e.g., you@mail.com).";
      valid = false;
    }

    // Rating (must choose 1–5)
    const ratingChosen = Array.from(ratingInputs).some(r => r.checked);
    if (!ratingChosen) {
      ratingError.textContent = "Please select a rating (1–5).";
      valid = false;
    }

    // Message (must be at least 5 chars)
    const message = messageInput.value.trim();
    if (message.length < 5) {
      messageError.textContent = "Please enter at least 5 characters.";
      valid = false;
    }

    return valid;
  }

  // ----- Bind validation on submit -----
  form.addEventListener('submit', (e) => {
    if (!validateFeedback()) {
      e.preventDefault();
      // Scroll to the first error for better UX
      const firstError = document.querySelector('.errors:not(:empty)');
      if (firstError) firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });

  // ----- Live validation while typing -----
  [nameInput, emailInput, messageInput, ...ratingInputs].forEach((el) => {
    el.addEventListener('input', validateFeedback);
    el.addEventListener('change', validateFeedback);
  });
});
