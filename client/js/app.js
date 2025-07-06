async function loadRestaurants(q = '') {
  const list = document.getElementById('list');
  list.setAttribute('aria-busy', 'true');
  // show skeletons while loading
  list.innerHTML = '';
  for (let i = 0; i < 3; i++) {
    const s = document.createElement('article');
    s.className = 'card skeleton';
    s.innerHTML = '<div class="thumb"></div><div class="card-body"><div class="line"></div><div class="line short"></div></div>';
    list.appendChild(s);
  }

  try {
    const url = 'http://localhost/restaurant-service/server/api/restaurants.php' + (q ? '?q=' + encodeURIComponent(q) : '');
    const res = await fetch(url);
    const data = await res.json();

    // render cards
    list.innerHTML = '';
    if (!Array.isArray(data) || data.length === 0) {
      list.innerHTML = '<p class="muted">No restaurants found.</p>';
    } else {
      data.forEach(r => {
        const el = document.createElement('article');
        el.className = 'card';
        el.innerHTML = `
          <div class="thumb"></div>
          <div class="card-body">
            <h4>${escapeHtml(r.name)}</h4>
            <p class="muted">${escapeHtml(r.location)}</p>
            <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
              <button
                class="btn btn-primary"
                style="background: linear-gradient(90deg, #ff6b6b, #ff8787); color: #fff; padding: 8px 16px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.1);"
                onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 10px rgba(0,0,0,0.15)';"
                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.1)';"
                onclick="reserveRestaurant(${r.id})">
                Reserve
              </button>

              <a
                class="btn btn-primary"
                style="background: #f0f0f0; color: #333; padding: 8px 16px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0,0,0,0.08);"
                onmouseover="this.style.background='#e0e0e0'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.1)';"
                onmouseout="this.style.background='#f0f0f0'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.08)';"
                href="restaurant.html?id=${r.id}">
                Details
              </a>
            </div>
          </div>`;
        list.appendChild(el);
      });
    }
  } catch (err) {
    list.innerHTML = '<p class="muted">Failed to load restaurants.</p>';
    console.error(err);
  } finally {
    list.setAttribute('aria-busy', 'false');
  }
}

function escapeHtml(s) {
  if (!s) return '';
  return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": "&#39;" })[c]);
}

function reserveRestaurant(id) {
  const user = JSON.parse(localStorage.getItem("user"));
  if (!user) {
    alert("Please login to reserve");
    location = "login.html";
    return;
  }

  fetch("http://localhost/restaurant-service/server/api/reservations.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      user_id: user.id,
      restaurant_id: id,
      date: new Date().toISOString().slice(0, 10)
    })
  })
    .then(res => res.json())
    .then(() => alert("Reservation successful ✅"));
}

// initial load
loadRestaurants();
// load third-party services (hotels, taxis, tours)
async function loadServices() {
  const container = document.getElementById('services');
  if (!container) return;
  container.setAttribute('aria-busy', 'true');
  container.innerHTML = '';
  // show three skeletons
  for (let i = 0; i < 3; i++) {
    const s = document.createElement('article');
    s.className = 'card skeleton';
    s.innerHTML = '<div class="thumb"></div><div class="card-body"><div class="line"></div><div class="line short"></div></div>';
    container.appendChild(s);
  }

  // try fetching from a partner endpoint, fall back to sample data
  let data = null;
  try {
    // use a timeout so a hanging partner endpoint doesn't leave skeletons forever
    const controller = new AbortController();
    const id = setTimeout(() => controller.abort(), 3000);
    const res = await fetch('/dummy-consumer/api/services', { signal: controller.signal });
    clearTimeout(id);
    if (res && res.ok) {
      try {
        data = await res.json();
      } catch (errJson) {
        console.warn('Failed to parse services JSON, falling back', errJson);
      }
    }
  } catch (e) {
    // network error or abort
    console.warn('Services fetch failed or timed out, using fallback data', e);
  }

  if (!data) {
    data = {
      hotels: [{ id: 1, name: 'Grandview Hotel', location: 'City Center' }],
      taxis: [{ id: 1, name: 'City Taxi Co', location: '24/7' }],
      tours: [{ id: 1, name: 'City Highlights Tour', location: 'City' }]
    };
  }

  // additionally try to fetch taxis from the external taxi partner and replace taxis if successful
  try {
    const controller2 = new AbortController();
    const tid = setTimeout(() => controller2.abort(), 3000);
    const taxiRes = await fetch('../server/api/taxi.php', { signal: controller2.signal });
    clearTimeout(tid);
    if (taxiRes && taxiRes.ok) {
      const taxiData = await taxiRes.json();
      if (Array.isArray(taxiData) && taxiData.length) {
        // map partner taxi schema to a generic display shape
        data.taxis = taxiData.map(t => ({
          id: t.id,
          name: t.name,
          description: t.description || '',
          base_price: t.base_price || null,
          price_per_km: t.price_per_km || null
        }));
      }
    }
  } catch (e) {
    console.warn('Taxi partner fetch failed or timed out, keeping existing taxis', e);
  }

  // try to fetch tours from our server proxy to the external tours API
  try {
    const controller3 = new AbortController();
    const tid3 = setTimeout(() => controller3.abort(), 3000);
    const tourRes = await fetch('../server/api/tours.php', { signal: controller3.signal });
    clearTimeout(tid3);
    if (tourRes && tourRes.ok) {
      const tourJson = await tourRes.json();
      // expected shape: { source: 'db', data: [ { id, guide_id, title, location, price, schedule_date } ] }
      if (tourJson && Array.isArray(tourJson.data)) {
        data.tours = tourJson.data.map(t => ({
          id: t.id,
          name: t.title || t.name || 'Tour',
          location: t.location || '',
          description: t.schedule_date ? 'Date: ' + t.schedule_date : (t.description || ''),
          base_price: t.price || null
        }));
      }
    }
  } catch (e) {
    console.warn('Tours partner fetch failed or timed out, keeping existing tours', e);
  }

  // render each service item as its own card (one-by-one)
container.innerHTML = '';

const categories = [
  ['Taxis', data.taxis || []],
  ['Tours', data.tours || []],
  ['Hotels', data.hotels || []]
];

categories.forEach(([title, items]) => {
  const section = document.createElement('section');
  section.className = 'service-section';

  // Category title
  const titleEl = document.createElement('h3');
  titleEl.className = 'service-title';
  titleEl.textContent = title;
  section.appendChild(titleEl);

  // Empty state
  if (!items || items.length === 0) {
    const empty = document.createElement('div');
    empty.className = 'card empty-card';
    empty.innerHTML = `<div class="card-body muted">No items</div>`;
    section.appendChild(empty);
    container.appendChild(section);
    return;
  }

  // Cards grid
  const grid = document.createElement('div');
  grid.className = 'cards-grid';

  items.forEach(it => {
    const card = document.createElement('article');
    card.className = 'card';

    const desc = it.description
      ? `<div class="muted">${escapeHtml(it.description)}</div>`
      : it.location
      ? `<div class="muted">${escapeHtml(it.location)}</div>`
      : '';

    const price =
      it.base_price || it.price_per_km
        ? `<div class="muted">
            ${it.base_price ? 'Base: $' + escapeHtml(it.base_price) : ''}
            ${it.base_price && it.price_per_km ? ' · ' : ''}
            ${it.price_per_km ? 'Per km: $' + escapeHtml(it.price_per_km) : ''}
          </div>`
        : '';

    card.innerHTML = `
      <div class="card-body">
        <h4>${escapeHtml(it.name)}</h4>
        ${desc}
        ${price}
        ${title === 'Tours' && it.id ? `<div style="margin-top:10px"><a class="btn-ghost" href="tour.html?id=${encodeURIComponent(it.id)}">Details</a></div>` : ''}
      </div>
    `;

    grid.appendChild(card);
  });

  section.appendChild(grid);
  container.appendChild(section);
});

container.setAttribute('aria-busy', 'false');
}

loadServices();
