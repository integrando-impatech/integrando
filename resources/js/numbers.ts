/** 1,375. The hours of a slot never have more than 3 decimals. */
export const formatNumber = (number: number) => number.toLocaleString('pt-BR', { maximumFractionDigits: 3 });

/** 1,375 hora */
export const formatHours = (hours: number) => `${formatNumber(hours)} ${hours > 0 && hours < 2 ? 'hora' : 'horas'}`;
