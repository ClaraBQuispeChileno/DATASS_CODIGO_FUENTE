function locationUtm(lat, lon) {
    if (!Number.isFinite(lat) || !Number.isFinite(lon) || lat < -80 || lat >= 84
        || lon < -180 || lon > 180 || typeof proj4 !== 'function') {
        return null;
    }
    let zone = Math.min(60, Math.floor((lon + 180) / 6) + 1);
    if (lat >= 56 && lat < 64 && lon >= 3 && lon < 12) {
        zone = 32;
    } else if (lat >= 72 && lon >= 0 && lon < 42) {
        zone = lon < 9 ? 31 : lon < 21 ? 33 : lon < 33 ? 35 : 37;
    }
    const south = lat < 0;
    const [east, north] = proj4('EPSG:4326', `EPSG:${(south ? 32700 : 32600) + zone}`, [lon, lat]);
    return { zone, south, east, north };
}
