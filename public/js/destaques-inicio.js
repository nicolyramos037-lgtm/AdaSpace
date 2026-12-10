const carousel = document.querySelector("[data-home-carousel]");

if (carousel) {
    const slides = [...carousel.querySelectorAll("[data-home-slide]")];
    const controls = carousel.querySelector("[data-home-slide-controls]");
    const buttons = [...controls.querySelectorAll("button")];

    function showSlide(selected) {
        slides.forEach((slide, index) => { slide.hidden = index !== selected; });
        buttons.forEach((button, index) => button.setAttribute("aria-pressed", String(index === selected)));
    }

    buttons.forEach((button, index) => button.addEventListener("click", () => showSlide(index)));
    showSlide(0);
    controls.hidden = false;
}
