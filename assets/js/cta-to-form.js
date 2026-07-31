document.addEventListener("DOMContentLoaded", () => {
  const formSection = document.getElementById("quote-form-section");
  const firstField = document.getElementById("name");

  if (!formSection) {
    return;
  }

  const ctaButtons = document.querySelectorAll(".btn-green button, .btn-yellow button");

  ctaButtons.forEach((button) => {
    const isSubmitInsideForm = button.closest("#quote-form");
    if (isSubmitInsideForm) {
      return;
    }

    button.addEventListener("click", (event) => {
      event.preventDefault();

      formSection.scrollIntoView({
        behavior: "smooth",
        block: "start",
      });

      if (firstField) {
        window.setTimeout(() => firstField.focus(), 450);
      }
    });
  });
});
