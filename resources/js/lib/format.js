const faNumberFormat = new Intl.NumberFormat('fa-IR');
const faDateFormat = new Intl.DateTimeFormat('fa-IR', { year: 'numeric', month: 'long', day: 'numeric' });
const faDateTimeFormat = new Intl.DateTimeFormat('fa-IR', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

export function faNumber(value) {
    return faNumberFormat.format(value);
}

export function faPrice(value) {
    return `${faNumber(value)} تومان`;
}

export function faDate(iso) {
    if (!iso) return '';
    return faDateFormat.format(new Date(iso));
}

export function faDateTime(iso) {
    if (!iso) return '';
    return faDateTimeFormat.format(new Date(iso));
}
