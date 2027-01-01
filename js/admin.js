const weatherCodes = {
  0: "Clear sky", 1: "Mainly clear", 2: "Partly cloudy", 3: "Overcast",
  45: "Fog", 48: "Fog",
  51: "Light drizzle", 53: "Drizzle", 55: "Heavy drizzle",
  61: "Light rain", 63: "Rain", 65: "Heavy rain",
  80: "Rain showers", 81: "Rain showers", 82: "Heavy showers",
  95: "Thunderstorm", 96: "Thunderstorm", 99: "Thunderstorm"
};

async function loadWeather() {
  const box = document.getElementById("weatherBox");
  const url = "https://api.open-meteo.com/v1/forecast"
    + "?latitude=3.4836&longitude=103.3996"
    + "&current=temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code"
    + "&timezone=Asia%2FKuala_Lumpur";

  try {
    const response = await fetch(url);
    if (!response.ok) {
      throw new Error("HTTP " + response.status);
    }
    const data = await response.json();
    const c = data.current;
    const description = weatherCodes[c.weather_code] || "Unknown";

    box.className = "";
    box.innerHTML =
      '<div class="display-6">' + c.temperature_2m + '&deg;C</div>' +
      '<div>' + description + '</div>' +
      '<div class="text-muted">Humidity ' + c.relative_humidity_2m +
      '% &middot; Wind ' + c.wind_speed_10m + ' km/h</div>';
  } catch (error) {
    box.className = "text-danger";
    box.textContent = "Weather information is currently unavailable.";
  }
}

loadWeather();