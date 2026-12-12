import type { CSSProperties } from 'react';
import { isSheet } from '@/lib/print/types';
import type {
    Paper,
    PrintDocument,
    PrintRow,
    PrintSection,
} from '@/lib/print/types';
import { cn } from '@/lib/utils';
import '../../../css/paper.css';

const FONT_PX = { s: 10.5, m: 12, l: 14 };
const LOGO_MM = { s: 10, m: 16, l: 24 };

/** Narrow rolls hold fewer letters on a line, so their text is a little smaller. */
export function fontPixels(paper: Paper): number {
    const size = FONT_PX[paper.font_size];

    return isSheet(paper) ? size + 1 : paper.width < 70 ? size * 0.92 : size;
}

/** The one drawing of everything that is printed, on screen and on paper. */
export function ReceiptPaper({
    document,
    paper,
    copyMark,
}: {
    document: PrintDocument;
    paper: Paper;
    /** For a reprint, so two receipts are never taken for two sales. */
    copyMark?: string;
}) {
    const sheet = isSheet(paper);
    const sections = document.sections.map((section) =>
        section.type === 'rows'
            ? {
                  ...section,
                  rows: section.rows.filter(
                      ({ key }) => key !== 'vat' || paper.show_vat,
                  ),
              }
            : section,
    );
    const meta = sections.filter(
        (section) => section.type === 'rows' && section.start,
    );
    const rest = sections.filter((section) => !meta.includes(section));

    return (
        <article
            lang={document.lang}
            className={cn(
                'paper',
                sheet && 'paper-sheet',
                paper.font === 'mono' && 'paper-mono',
                paper.font === 'bangla' && 'paper-bangla',
                paper.bold_totals && 'paper-bold',
            )}
            style={
                {
                    '--paper-width': paper.width,
                    '--paper-margin': paper.margin,
                    '--paper-font': `${fontPixels(paper)}px`,
                    '--paper-logo': LOGO_MM[paper.logo_size],
                    minHeight: paper.height ? `${paper.height}mm` : undefined,
                } as CSSProperties
            }
        >
            <div className="paper-top">
                <header className="paper-head">
                    {paper.show_logo && document.logo && (
                        <img
                            className="paper-logo paper-line"
                            src={document.logo}
                            alt=""
                        />
                    )}
                    <h2 className="paper-name paper-line">
                        {document.heading}
                    </h2>
                    {document.lines.map((line) => (
                        <p key={line} className="paper-line-text paper-line">
                            {line}
                        </p>
                    ))}
                    {!sheet && document.subtitle && (
                        <p className="paper-subtitle paper-line">
                            {document.subtitle}
                        </p>
                    )}
                    {!sheet && copyMark && (
                        <p className="paper-copy-mark paper-line">{copyMark}</p>
                    )}
                </header>
                {sheet && (
                    <div className="paper-meta">
                        <p className="paper-doc-title paper-line">
                            {document.subtitle ?? document.title}
                        </p>
                        {copyMark && (
                            <p className="paper-copy-mark paper-line">
                                {copyMark}
                            </p>
                        )}
                        <Sections sections={meta} sheet />
                    </div>
                )}
            </div>
            <Sections sections={sheet ? rest : sections} sheet={sheet} />
            {document.footer && (
                <p className="paper-section paper-footer paper-line">
                    {document.footer}
                </p>
            )}
        </article>
    );
}

function Sections({
    sections,
    sheet,
}: {
    sections: PrintSection[];
    sheet: boolean;
}) {
    return sections.map((section, index) => {
        if (section.type === 'text') {
            return (
                <p
                    key={index}
                    className="paper-section paper-line-text paper-line"
                >
                    {section.text}
                </p>
            );
        }

        if (section.type === 'rows') {
            return (
                <section
                    key={index}
                    className={cn(
                        'paper-section',
                        section.totals && 'paper-totals',
                    )}
                >
                    {section.title && (
                        <h3 className="paper-line">{section.title}</h3>
                    )}
                    {section.rows.map((row, rowIndex) => (
                        <Row key={rowIndex} row={row} start={section.start} />
                    ))}
                </section>
            );
        }

        return (
            <section key={index} className="paper-section">
                <table>
                    <thead>
                        <tr className="paper-line">
                            <th>{section.head.item}</th>
                            {sheet && (
                                <th className="paper-number">
                                    {section.head.price}
                                </th>
                            )}
                            <th className="paper-number">
                                {section.head.quantity}
                            </th>
                            <th className="paper-number">
                                {section.head.total}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {section.items.map((item, itemIndex) => (
                            <tr key={itemIndex} className="paper-line">
                                <td>
                                    {item.name}
                                    {!sheet && (
                                        <div className="paper-detail">
                                            {item.price} × {item.quantity}
                                        </div>
                                    )}
                                </td>
                                {sheet && (
                                    <td className="paper-number">
                                        {item.price}
                                    </td>
                                )}
                                <td className="paper-number">
                                    {item.quantity}
                                </td>
                                <td className="paper-number">{item.total}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </section>
        );
    });
}

function Row({ row, start }: { row: PrintRow; start?: boolean }) {
    return (
        <div
            className={cn(
                'paper-row paper-line',
                start && 'paper-row-start',
                row.strong && 'paper-row-strong',
                row.muted && 'paper-row-muted',
            )}
        >
            <span>{start ? `${row.label}:` : row.label}</span>
            <span>{row.value}</span>
        </div>
    );
}
