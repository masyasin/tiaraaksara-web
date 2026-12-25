/**
 * Satu-satunya pemakai `dangerouslySetInnerHTML` (SEC-009). Hanya untuk HTML
 * yang sudah disanitasi server saat simpan dan saat render (`HtmlSanitizer`).
 */
export function SafeHtml({ html, className }: { html: string; className?: string }) {
    // eslint-disable-next-line react/no-danger -- disanitasi server (SEC-009)
    return <div className={className} dangerouslySetInnerHTML={{ __html: html }} />;
}
