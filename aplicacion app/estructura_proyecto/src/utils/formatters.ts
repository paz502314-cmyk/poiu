/**
 * Formatea un valor numérico a pesos colombianos (COP).
 * Ejemplo: 35000 -> "$35.000"
 */
export function formatCurrency(amount: number): string {
  const formatted = Math.round(amount)
    .toString()
    .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  return `$${formatted}`;
}

/**
 * Formatea una fecha YYYY-MM-DD a formato visual DD/MM/YYYY.
 * Ejemplo: "2026-11-06" -> "06/11/2026"
 */
export function formatDate(dateString: string): string {
  if (!dateString) return '';
  const parts = dateString.split('-');
  if (parts.length === 3) {
    const [year, month, day] = parts;
    return `${day}/${month}/${year}`;
  }
  return dateString;
}

/**
 * Formatea una hora HH:MM:SS a formato de 12 horas (hh:mm AM/PM).
 * Ejemplo: "11:30:00" -> "11:30 AM", "16:45:00" -> "04:45 PM"
 */
export function formatTime(timeString: string): string {
  if (!timeString) return '';
  const parts = timeString.split(':');
  if (parts.length >= 2) {
    let hours = parseInt(parts[0], 10);
    const minutes = parts[1];
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12;
    hours = hours ? hours : 12; // El 0 se convierte en 12
    const strHours = hours < 10 ? `0${hours}` : `${hours}`;
    return `${strHours}:${minutes} ${ampm}`;
  }
  return timeString;
}

/**
 * Formatea duración en minutos a formato legible "X h Y min".
 * Ejemplo: 255 -> "4 h 15 min"
 */
export function formatDuration(minutes?: number): string {
  if (!minutes || minutes <= 0) return 'Tiempo no estimado';
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  if (h === 0) return `${m} min`;
  if (m === 0) return `${h} h`;
  return `${h} h ${m} min`;
}
