// Set your countdown end time (YYYY-MM-DDTHH:MM:SS)
const endDate = new Date("2025-04-30T23:59:59").getTime();

function updateCountdown() {
  const now = new Date().getTime();
  const distance = endDate - now;

  if (distance <= 0) {
    document.querySelector(".countdown").innerHTML = "<h2>Deal Expired!</h2>";
    clearInterval(interval);
    return;
  }

  const days = Math.floor(distance / (1000 * 60 * 60 * 24));
  const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
  const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
  const seconds = Math.floor((distance % (1000 * 60)) / 1000);

  setFlip("days", days);
  setFlip("hours", hours);
  setFlip("minutes", minutes);
  setFlip("seconds", seconds);
}

function setFlip(id, value) {
  const el = document.getElementById(id);
  const newVal = String(value).padStart(2, "0");

  if (el.innerText !== newVal) {
    el.classList.remove("animate");
    void el.offsetWidth; // Force reflow
    el.innerText = newVal;
    el.classList.add("animate");
  }
}

updateCountdown();
const interval = setInterval(updateCountdown, 1000);
