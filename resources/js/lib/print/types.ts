export type PrintRow = {
    label: string;
    value: string;
    strong?: boolean;
    muted?: boolean;
    /** Names a row that a setting can hide. */
    key?: string;
};

export type PrintSection =
    | {
          type: 'rows';
          title: string | null;
          rows: PrintRow[];
          /** Label and value together, instead of at both edges. */
          start?: boolean;
          totals?: boolean;
      }
    | {
          type: 'items';
          head: Record<'item' | 'price' | 'quantity' | 'total', string>;
          items: Record<'name' | 'price' | 'quantity' | 'total', string>[];
      }
    | { type: 'text'; text: string };

/** Made by the server, already translated and formatted. */
export type PrintDocument = {
    title: string;
    lang: string;
    logo: string | null;
    heading: string;
    lines: string[];
    subtitle: string | null;
    sections: PrintSection[];
    footer: string | null;
};

export type Paper = {
    size: string;
    /** Millimetres. Width of the paper itself, margins included. */
    width: number;
    /** Null is as long as the text, for paper on a roll. */
    height: number | null;
    margin: number;
    font_size: 's' | 'm' | 'l';
    font: 'inter' | 'mono' | 'bangla';
    show_logo: boolean;
    logo_size: 's' | 'm' | 'l';
    show_vat: boolean;
    bold_totals: boolean;
    copies: number;
    auto_print: boolean;
};

export type PrintJob = { document: PrintDocument; paper: Paper };

/** Office paper gets an invoice. Everything else is a till roll. */
export function isSheet(paper: Paper): boolean {
    return ['a4', 'a5', 'letter'].includes(paper.size.toLowerCase());
}
