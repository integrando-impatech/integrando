import { formatDate, formatTime } from './dates';
import type { Moment } from './types/pages';

export type Report = {
    fileName: string;
    title: string;
    /** The lines under the title, such as the period. */
    lines: string[];
    tables: { title?: string; headers: string[]; rows: (string | number)[][] }[];
};

/** Saves a report as a PDF file. The code that makes it only loads now, because few people use it. */
export async function savePdf({ fileName, title, lines, tables }: Report) {
    const [{ jsPDF }, { autoTable }] = await Promise.all([import('jspdf'), import('jspdf-autotable')]);
    const document = new jsPDF();
    const margin = 14;
    const now = new Date().toISOString() as Moment;
    const details = [...lines, `Gerado em ${formatDate(now)}, ${formatTime(now)}`];

    document.setFontSize(16).text(title, margin, 18);
    document.setFontSize(10).text(details, margin, 26);

    let top = 26 + details.length * 5;

    for (const table of tables) {
        if (table.title) {
            // A title never stays alone at the end of a page.
            if (top > document.internal.pageSize.getHeight() - 40) {
                document.addPage();
                top = 18;
            }

            document.setFontSize(12).text(table.title, margin, top + 4);
            top += 7;
        }

        autoTable(document, {
            startY: top,
            margin,
            head: [table.headers],
            body: table.rows,
            styles: { fontSize: 9 },
            headStyles: { fillColor: '#d0c4ac', textColor: '#262626' },
            didDrawPage: (page) => {
                top = (page.cursor?.y ?? top) + 8;
            },
        });
    }

    for (let page = 1; page <= document.getNumberOfPages(); page++) {
        document.setPage(page);
        document
            .setFontSize(8)
            .text(
                `Integrando, projeto de extensão do IMPA Tech. Página ${page} de ${document.getNumberOfPages()}`,
                margin,
                document.internal.pageSize.getHeight() - 8,
            );
    }

    document.save(`${fileName}.pdf`);
}
