async function fetchJSON(url) {
  try {
    const res = await fetch(url);
    if (!res.ok) throw new Error("HTTP " + res.status);
    return await res.json();
  } catch (err) {
    console.error("Failed to fetch", url, err);
    return [];
  }
}

async function loadDashboard() {
  // 1. Restaurants (from your main system)
  const restaurants = await fetchJSON("http://localhost/restaurant-service/server/api/restaurants.php");
  const restaurantsList = document.getElementById("restaurantsList");
  restaurantsList.innerHTML = restaurants.map(r => `<div class="card"><h4>${r.name}</h4><p>${r.location}</p></div>`).join("");

  // 2. Hotels (dummy)
  const hotels = await fetchJSON("api/hotels.php");
  const hotelsList = document.getElementById("hotelsList");
  hotelsList.innerHTML = hotels.map(h => `<div class="card"><h4>${h.name}</h4><p>${h.location} - Rating: ${h.rating}</p></div>`).join("");

  // 3. Tours (dummy)
  const tours = await fetchJSON("api/tours.php");
  const toursList = document.getElementById("toursList");
  toursList.innerHTML = tours.map(t => `<div class="card"><h4>${t.name}</h4><p>${t.location} - $${t.price}</p></div>`).join("");

  // 4. Taxis (dummy)
  const taxis = await fetchJSON("api/taxis.php");
  const taxisList = document.getElementById("taxisList");
  taxisList.innerHTML = taxis.map(t => `<div class="card"><h4>${t.name}</h4><p>Price per km: $${t.price_per_km}</p></div>`).join("");
}

// Load dashboard on page load
window.addEventListener("DOMContentLoaded", loadDashboard);
