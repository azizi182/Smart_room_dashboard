// ================= DARK / LIGHT THEME =================
function toggleTheme() {
  document.body.classList.toggle("dark");

  const themeIcon = document.getElementById("themeIcon");

  if (document.body.classList.contains("dark")) {
    localStorage.setItem("theme", "dark");

    if (themeIcon) {
      themeIcon.textContent = "☀️";
      themeIcon.title = "Switch to light mode";
    }
  } else {
    localStorage.setItem("theme", "light");

    if (themeIcon) {
      themeIcon.textContent = "🌙";
      themeIcon.title = "Switch to dark mode";
    }
  }
}

// ================= APPLY SAVED THEME =================
window.onload = function () {
  const savedTheme = localStorage.getItem("theme");
  const themeIcon = document.getElementById("themeIcon");

  if (savedTheme === "dark") {
    document.body.classList.add("dark");

    if (themeIcon) {
      themeIcon.textContent = "☀️";
      themeIcon.title = "Switch to light mode";
    }
  } else {
    if (themeIcon) {
      themeIcon.textContent = "🌙";
      themeIcon.title = "Switch to dark mode";
    }
  }

  loadEmptyChart();
};

// ================= EMPTY CHART FIRST =================
let sensorChart = null;

function loadEmptyChart() {
  const chartCanvas = document.getElementById("sensorChart");

  if (!chartCanvas) return;

  const ctx = chartCanvas.getContext("2d");

  sensorChart = new Chart(ctx, {
    type: "line",
    data: {
      labels: [],
      datasets: [
        {
          label: "Temperature",
          data: [],
          borderWidth: 2,
          tension: 0.4
        },
        {
          label: "Humidity",
          data: [],
          borderWidth: 2,
          tension: 0.4
        },
        {
          label: "Sound",
          data: [],
          borderWidth: 2,
          tension: 0.4
        },
        {
          label: "Light",
          data: [],
          borderWidth: 2,
          tension: 0.4
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: "bottom"
        }
      },
      scales: {
        y: {
          beginAtZero: true
        }
      }
    }
  });
}