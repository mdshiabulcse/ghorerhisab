/**
 * Render a DOM node (Bangla HTML) to a multi-page A4 PDF via canvas.
 * Browser fonts keep Bengali shaping intact — no DomPDF.
 * jspdf/html2canvas are loaded on demand so Statement stays in the Vite manifest.
 */
export async function downloadElementAsPdf(element, filename = 'statement.pdf') {
    if (!element) {
        throw new Error('PDF element missing');
    }

    const [{ default: html2canvas }, { jsPDF }] = await Promise.all([
        import('html2canvas'),
        import('jspdf'),
    ]);

    await document.fonts?.ready?.catch?.(() => {});

    const canvas = await html2canvas(element, {
        scale: Math.min(2, window.devicePixelRatio || 2),
        useCORS: true,
        allowTaint: true,
        backgroundColor: '#ffffff',
        logging: false,
        windowWidth: element.scrollWidth,
        windowHeight: element.scrollHeight,
    });

    const imgData = canvas.toDataURL('image/png');
    const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4', compress: true });
    const pageWidth = pdf.internal.pageSize.getWidth();
    const pageHeight = pdf.internal.pageSize.getHeight();
    const margin = 8;
    const usableWidth = pageWidth - margin * 2;
    const usableHeight = pageHeight - margin * 2;
    const imgHeight = (canvas.height * usableWidth) / canvas.width;

    let heightLeft = imgHeight;
    let offsetY = 0;

    pdf.addImage(imgData, 'PNG', margin, margin + offsetY, usableWidth, imgHeight, undefined, 'FAST');
    heightLeft -= usableHeight;

    while (heightLeft > 1) {
        offsetY -= usableHeight;
        pdf.addPage();
        pdf.addImage(imgData, 'PNG', margin, margin + offsetY, usableWidth, imgHeight, undefined, 'FAST');
        heightLeft -= usableHeight;
    }

    pdf.save(filename);
}
