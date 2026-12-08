"use client";

import "leaflet/dist/leaflet.css";
import { useEffect, useRef } from "react";

const TILE_URL = "https://tile.openstreetmap.org/{z}/{x}/{y}.png";

/** One-pin map (OpenStreetMap, no key). Same grey/dark tile treatment as the home projects map. */
export function FindUsMap({ lat, lng, label }: { lat: number; lng: number; label: string }) {
  const host = useRef<HTMLDivElement>(null);

  useEffect(() => {
    let map: import("leaflet").Map | undefined;
    let dead = false;
    (async () => {
      const L = await import("leaflet");
      if (dead || !host.current) return;
      map = L.map(host.current, { center: [lat, lng], zoom: 15, scrollWheelZoom: false });
      L.tileLayer(TILE_URL, { maxZoom: 19, className: "pmap-tiles", attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' }).addTo(map);
      const icon = L.divIcon({
        className: "pmap-pin",
        html: '<span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><path d="M4 21V5l9-2v18M13 9l7 2v10M8 8h1M8 12h1M8 16h1M17 14h1M17 18h1"/></svg></span>',
        iconSize: [34, 34],
        iconAnchor: [17, 17],
      });
      L.marker([lat, lng], { icon, title: label, alt: label }).addTo(map);
    })();
    return () => {
      dead = true;
      map?.remove();
    };
  }, [lat, lng, label]);

  return <div className="fu-canvas" ref={host} role="application" aria-label={label} />;
}
