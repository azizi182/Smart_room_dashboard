function showSection(sectionId) {
  const sections = document.querySelectorAll(".page-section");

  sections.forEach(section => {
    section.classList.remove("active");
  });

  document.getElementById(sectionId).classList.add("active");
}

function toggleTheme() {
  document.body.classList.toggle("dark");

  if (document.body.classList.contains("dark")) {
    localStorage.setItem("theme", "dark");
  } else {
    localStorage.setItem("theme", "light");
  }
}

window.onload = function () {
  const savedTheme = localStorage.getItem("theme");

  if (savedTheme === "dark") {
    document.body.classList.add("dark");
  }

  loadChart();
};

function loadChart() {
  const chartCanvas = document.getElementById("sensorChart");

  if (!chartCanvas) return;

  const ctx = chartCanvas.getContext("2d");

  new Chart(ctx, {
    type: "line",
    data: {
      labels: ["10:00", "10:05", "10:10", "10:15", "10:20", "10:25"],
      datasets: [
        {
          label: "Temperature",
          data: [30, 31, 30, 32, 33, 31],
          borderWidth: 2,
          tension: 0.4
        },
        {
          label: "Humidity",
          data: [75, 76, 74, 78, 80, 77],
          borderWidth: 2,
          tension: 0.4
        },
        {
          label: "Sound",
          data: [65, 70, 120, 80, 75, 130],
          borderWidth: 2,
          tension: 0.4
        },
        {
          label: "Light",
          data: [18, 15, 10, 22, 19, 20],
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