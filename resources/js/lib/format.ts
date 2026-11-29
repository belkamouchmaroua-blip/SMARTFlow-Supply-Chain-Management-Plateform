export function money(value: number | string | null | undefined, digits = 0): string {
    const amount = Number(value ?? 0);
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    }).format(amount);
}

export function compact(value: number | string | null | undefined): string {
    const amount = Number(value ?? 0);
    return new Intl.NumberFormat('en-US', {
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(amount);
}

export function number(value: number | string | null | undefined): string {
    return new Intl.NumberFormat('en-US').format(Number(value ?? 0));
}

export function percent(value: number | string | null | undefined, digits = 1): string {
    return `${Number(value ?? 0).toFixed(digits)}%`;
}
