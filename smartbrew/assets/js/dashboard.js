(function () {
  var node = document.getElementById("chart-data");
  if (!node || !window.Chart) return;
  var data = JSON.parse(node.textContent);
  var colors = ["#35251D", "#C58B45", "#77917B", "#8C5A3C", "#D7B48A", "#4E6A58"];
  Chart.defaults.font.family = "Outfit, Segoe UI, sans-serif";
  Chart.defaults.font.size = 12;
  Chart.defaults.color = "#6B5E55";
  function bar(id, labels, values, horizontal) {
    var canvas = document.getElementById(id);
    if (!canvas) return;
    new Chart(canvas, {
      type: "bar",
      data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderRadius: 8 }] },
      options: {
        indexAxis: horizontal ? "y" : "x",
        plugins: { legend: { display: false } },
        scales: { x: { grid: { display: false } }, y: { grid: { color: "rgba(53,37,29,.08)" } } }
      }
    });
  }
  function line(id, labels, values) {
    new Chart(document.getElementById(id), {
      type: "line",
      data: { labels: labels, datasets: [{ data: values, borderColor: "#C58B45", backgroundColor: "rgba(197,139,69,.18)", fill: true, tension: .25, pointRadius: 0 }] },
      options: { plugins: { legend: { display: false } } }
    });
  }
  function doughnut(id, labels, values) {
    new Chart(document.getElementById(id), {
      type: "doughnut",
      data: { labels: labels, datasets: [{ data: values, backgroundColor: colors }] },
      options: { plugins: { legend: { position: "bottom" } } }
    });
  }
  line("chart-daily", data.daily.labels, data.daily.values);
  doughnut("chart-categories", data.categories.labels, data.categories.values);
  bar("chart-top", data.top.labels, data.top.values, true);
  bar("chart-hours", data.hours.labels, data.hours.values, false);
  doughnut("chart-guests", data.guests.labels, data.guests.values);
  doughnut("chart-reco", data.reco.labels, data.reco.values);
})();
