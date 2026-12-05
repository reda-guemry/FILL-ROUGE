import { useEffect, useRef } from "react";
import * as maplibregl from "maplibre-gl";
import workerUrl from "maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url";
import "maplibre-gl/dist/maplibre-gl.css";

maplibregl.setWorkerUrl(workerUrl);

const cartoKey = import.meta.env.VITE_CARTO_BASEMAP_KEY?.trim();
const basemap: string | maplibregl.StyleSpecification = cartoKey
  ? {
      version: 8,
      sources: {
        "carto-tiles": {
          type: "raster",
          tiles: [
            `https://basemaps.cartocdn.com/rastertiles/light_all/{z}/{x}/{y}.png?key=${encodeURIComponent(cartoKey)}`,
          ],
          tileSize: 256,
          attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>, &copy; <a href="https://carto.com/attributions">CARTO</a>',
        },
      },
      layers: [{ id: "carto-layer", type: "raster", source: "carto-tiles" }],
    }
  : "https://tiles.openfreemap.org/styles/positron";

export function useMap() {
  const mapContainer = useRef<HTMLDivElement | null>(null);
  const mapRef = useRef<maplibregl.Map | null>(null);

  useEffect(() => {
    if (!mapContainer.current || mapRef.current) {
      return;
    }

    if (maplibregl.getRTLTextPluginStatus() === "unavailable") {
      try {
        maplibregl.setRTLTextPlugin(
          "https://unpkg.com/@mapbox/mapbox-gl-rtl-text@0.3.0/dist/mapbox-gl-rtl-text.js",
          true,
        );
      } catch (error) {
        console.error("RTL Plugin error:", error);
      }
    }

    mapRef.current = new maplibregl.Map({
      container: mapContainer.current,
      style: basemap,
      center: [-7.62, 33.59],
      zoom: 16,
    });

    return () => {
      mapRef.current?.remove();
      mapRef.current = null;
    };
  }, []);

  return {
    mapContainer,
    mapRef,
  };
}
