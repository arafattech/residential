"use client";

import "leaflet/dist/leaflet.css";
import type * as Leaflet from "leaflet";
import { useEffect, useMemo, useRef, useState } from "react";
import type { Named, Pin } from "@/lib/projects";

type Props = {
  title: string;
  pins: Pin[];
  statuses: Named[];
  locations: Named[];
  types: Named[];
};

// OpenStreetMap tiles (no key needed). Colours are turned grey/dark with CSS (.pmap-tiles) to match the site theme.
// For heavy production traffic, switch to a hosted tile provider or Google Maps (see project-plan.md).
const TILE_URL = "https://tile.openstreetmap.org/{z}/{x}/{y}.png";
const DHAKA: [number, number] = [23.7925, 90.41];

export function ProjectsMap({ title, pins, statuses, locations, types }: Props) {
  const host = useRef<HTMLDivElement>(null);
  const wrap = useRef<HTMLDivElement>(null);
  const mapRef = useRef<Leaflet.Map | null>(null);
  const layerRef = useRef<Leaflet.LayerGroup | null>(null);
  const tileRef = useRef<Leaflet.TileLayer | null>(null);
  const libRef = useRef<typeof Leaflet | null>(null);
  const [ready, setReady] = useState(false);
  const [filter, setFilter] = useState({ location: "", status: "", type: "" });

  const shown = useMemo(
    () => pins.filter((p) => (!filter.location || p.location === filter.location) && (!filter.status || p.status === filter.status) && (!filter.type || p.type === filter.type)),
    [pins, filter],
  );

  // create the map once (Leaflet needs the browser)
  useEffect(() => {
    let cancelled = false;
    (async () => {
      const L = await import("leaflet");
      if (cancelled || !host.current || mapRef.current) return;
      libRef.current = L;
      const map = L.map(host.current, { center: DHAKA, zoom: 12, scrollWheelZoom: false, zoomControl: true, attributionControl: true });
      mapRef.current = map;
      layerRef.current = L.layerGroup().addTo(map);
      tileRef.current = L.tileLayer(TILE_URL, {
        maxZoom: 19,
        className: "pmap-tiles",
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
      }).addTo(map);
      // wheel zoom only after the visitor clicks the map, so the page can still scroll past it
      map.on("click", () => map.scrollWheelZoom.enable());
      map.on("mouseout", () => map.scrollWheelZoom.disable());
      setReady(true);
    })();
    return () => {
      cancelled = true;
      mapRef.current?.remove();
      mapRef.current = null;
    };
  }, []);

  // draw pins for the current filter
  useEffect(() => {
    const L = libRef.current;
    const map = mapRef.current;
    const layer = layerRef.current;
    if (!ready || !L || !map || !layer) return;
    layer.clearLayers();
    const icon = L.divIcon({
      className: "pmap-pin",
      html: '<span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><path d="M4 21V5l9-2v18M13 9l7 2v10M8 8h1M8 12h1M8 16h1M17 14h1M17 18h1"/></svg></span>',
      iconSize: [34, 34],
      iconAnchor: [17, 17],
      popupAnchor: [0, -16],
    });
    for (const p of shown) {
      const m = L.marker([p.lat, p.lng], { icon, title: p.name, alt: p.name, keyboard: true });
      const box = document.createElement("a");
      box.href = `/projects/${p.slug}`;
      box.className = "pmap-card";
      if (p.image) {
        const img = document.createElement("img");
        img.src = p.image.url;
        img.alt = "";
        img.loading = "lazy";
        box.appendChild(img);
      }
      const name = document.createElement("b");
      name.textContent = p.name;
      const addr = document.createElement("small");
      addr.textContent = p.address;
      box.append(name, addr);
      m.bindPopup(box, { closeButton: false, minWidth: 190, maxWidth: 230 });
      layer.addLayer(m);
    }
    if (shown.length > 1) map.fitBounds(L.latLngBounds(shown.map((p) => [p.lat, p.lng] as [number, number])), { padding: [60, 60], maxZoom: 14 });
    else if (shown.length === 1) map.setView([shown[0].lat, shown[0].lng], 14);
  }, [ready, shown]);

  const fullscreen = () => {
    const el = wrap.current;
    if (!el) return;
    if (document.fullscreenElement) void document.exitFullscreen();
    else void el.requestFullscreen?.().then(() => setTimeout(() => mapRef.current?.invalidateSize(), 200)).catch(() => {});
  };

  const sel = (name: keyof typeof filter, label: string, options: Named[]) => (
    <label className="pmap-select">
      <span className="sr-only-text">{label}</span>
      <select value={filter[name]} onChange={(e) => setFilter((f) => ({ ...f, [name]: e.target.value }))}>
        <option value="">{label}</option>
        {options.map((o) => (
          <option key={o.slug} value={o.slug}>
            {o.name}
          </option>
        ))}
      </select>
    </label>
  );

  return (
    <section className="pmap" aria-label={title}>
      <p className="pmap-word" aria-hidden>
        {title}
      </p>
      <h2 className="sr-only-text">{title}</h2>
      <div className="pmap-wrap" ref={wrap}>
        <div className="pmap-canvas" ref={host} role="application" aria-label="Map of Shanta projects" />
        <div className="pmap-bar">
          {sel("location", "All Locations", locations)}
          {sel("status", "Project Status", statuses)}
          {sel("type", "Project Type", types)}
        </div>
        <button type="button" className="pmap-full" onClick={fullscreen} aria-label="Toggle full screen map">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" /></svg>
        </button>
        {shown.length === 0 && <p className="pmap-empty">No projects match.</p>}
      </div>
      {/* crawlable list of the same projects */}
      <ul className="sr-only-text">
        {pins.map((p) => (
          <li key={p.slug}>
            <a href={`/projects/${p.slug}`}>{p.name}</a>
          </li>
        ))}
      </ul>
    </section>
  );
}
