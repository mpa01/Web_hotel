import {
  Armchair,
  Baby,
  Bath,
  Check,
  Coffee,
  CupSoda,
  Lock,
  Shirt,
  Snowflake,
  Sofa,
  Sun,
  Tv,
  Umbrella,
  Waves,
  Wifi,
  Wine,
} from 'lucide-react';

/**
 * Icono de un servicio. El nombre lo guarda el administrador en amenities.icon
 * (nombres de la librería Lucide). Si no se reconoce, se muestra un ✓.
 */
const ICONS = {
  armchair: Armchair,
  baby: Baby,
  bath: Bath,
  coffee: Coffee,
  'cup-soda': CupSoda,
  lock: Lock,
  shirt: Shirt,
  snowflake: Snowflake,
  sofa: Sofa,
  sun: Sun,
  tv: Tv,
  umbrella: Umbrella,
  waves: Waves,
  wifi: Wifi,
  wine: Wine,
};

export default function AmenityIcon({ icon, size = 18 }) {
  const Icon = ICONS[icon] ?? Check;
  return <Icon size={size} aria-hidden="true" />;
}
