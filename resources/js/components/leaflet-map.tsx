import type { CSSProperties } from 'react';
import { CircleMarker, MapContainer, TileLayer, Popup } from 'react-leaflet';
import 'leaflet/dist/leaflet.css';

type Props = {
    latitude: number;
    longitude: number;
    label?: string;
    className?: string;
};

/** Approximate location marker. We never reveal a precise street address to tenants. */
export default function LeafletMap({ latitude, longitude, label, className = '' }: Props) {
    const style: CSSProperties = { height: 280, width: '100%', borderRadius: 12 };

    return (
        <div className={className}>
            <MapContainer center={[latitude, longitude]} zoom={15} scrollWheelZoom={false} style={style} aria-label={label ?? 'Map'}>
                <TileLayer
                    attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                    url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                />
                <CircleMarker center={[latitude, longitude]} radius={12} pathOptions={{ color: '#059669', fillOpacity: 0.35 }}>
                    {label && <Popup>{label}</Popup>}
                </CircleMarker>
            </MapContainer>
            <p className="mt-1 text-xs text-muted-foreground">Approximate location. Confirm the exact address with the landlord.</p>
        </div>
    );
}
