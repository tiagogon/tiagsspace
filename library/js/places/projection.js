/**
 * The projection the coast (library/places/land.json) is drawn in: Lambert azimuthal
 * equal-area, its centre, radius, origin and scale read from the file, as
 * bin/menu-land.py projects it. Shared by the menu's map (library/js/menu/menu-map.js)
 * and the place's edit page (library/js/places/geo-admin.js); each gets this file's
 * versioned URL from the page (tiagsspace_places_projection_url()) and imports it.
 *
 * @param {object} land  land.json
 * @return {(lat: number, lng: number) => [number, number]}  a spot in the coast's viewBox units
 */
export function projector(land) {
	const P = land.projection, rad = Math.PI / 180, p0 = P.lat0 * rad;
	return (lat, lng) => {
		const l = (lng - P.lon0) * rad, p = lat * rad;
		const k = Math.sqrt(2 / (1 + Math.sin(p0) * Math.sin(p) + Math.cos(p0) * Math.cos(p) * Math.cos(l)));
		const X = P.R * k * Math.cos(p) * Math.sin(l);
		const Y = -P.R * k * (Math.cos(p0) * Math.sin(p) - Math.sin(p0) * Math.cos(p) * Math.cos(l));
		return [(X - land.origin[0]) * land.scale, (Y - land.origin[1]) * land.scale];
	};
}
