require("bootstrap/dist/css/bootstrap.min.css");
require("../css/main.css");
require("bootstrap");

document.querySelectorAll("[data-countup]").forEach((el) => {
  const target = Number(el.dataset.countup || 0);
  const duration = 650;
  const start = performance.now();

  const step = (now) => {
    const progress = Math.min((now - start) / duration, 1);
    el.textContent = Math.round(target * (1 - Math.pow(1 - progress, 3)));
    if (progress < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
});
