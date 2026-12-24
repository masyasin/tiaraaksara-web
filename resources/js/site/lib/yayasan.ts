/** Usia yayasan dalam tahun penuh; dirintis 25 April 1997. */
export const yayasanAge = (now: Date = new Date()): number => {
    const beforeAnniversary = now.getMonth() < 3 || (now.getMonth() === 3 && now.getDate() < 25);

    return now.getFullYear() - 1997 - (beforeAnniversary ? 1 : 0);
};
