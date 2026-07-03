import argparse
import sys
import os

# Função auxiliar para escapar caracteres HTML especiais
def esc(text):
    if not text:
        return ""
    return text.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;").replace('"', "&quot;")

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('entrada')
    parser.add_argument('saida')
    parser.add_argument('--header', default='MINISTÉRIO DE LOUVOR - VITÓRIA RÉGIA')
    parser.add_argument('--slot-label', default=None)
    args = parser.parse_args()

    # Tenta ler o arquivo de entrada
    try:
        with open(args.entrada, 'r', encoding='utf-8') as f:
            conteudo = f.read()
    except Exception as e:
        print(f"Erro ao ler entrada: {e}")
        sys.exit(1)

    # Css para formatação estilosa da cifra
    css = """
    @page {
        size: A4;
        margin: 15mm 15mm 20mm 15mm;
    }
    body {
        font-family: 'JetBrains Mono', 'Courier New', Courier, monospace;
        font-size: 11pt;
        line-height: 1.5;
        color: #1a1a1a;
        background: #ffffff;
    }
    pre {
        margin: 0;
        white-space: pre-wrap;
        font-family: inherit;
    }
    .footer {
        position: fixed;
        bottom: 2mm;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 6.5pt;
        color: #6B6B6B;
        letter-spacing: 0.5px;
        font-family: 'Arial', sans-serif;
        border-top: 1px solid rgba(0,0,0,0.06);
        padding-top: 4px;
    }
    .slot-tag {
        color: #AA6C33;
        font-weight: bold;
    }
    """

    footer_html = f'<div class="footer">{esc(args.header)}'
    if args.slot_label:
        footer_html += f' <span class="slot-tag">{esc(args.slot_label)}</span>'
    footer_html += '</div>'

    html_content = f"""<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>{css}</style>
</head>
<body>
    <pre>{esc(conteudo)}</pre>
    {footer_html}
</body>
</html>"""

    # Tenta gerar usando WeasyPrint (preferencial se instalado)
    try:
        import weasyprint
        weasyprint.HTML(string=html_content).write_pdf(args.saida)
        sys.exit(0)
    except ImportError:
        pass

    # Tenta gerar usando xhtml2pdf (segunda opção)
    try:
        from xhtml2pdf import pisa
        with open(args.saida, "w+b") as result_file:
            pisa_status = pisa.CreatePDF(html_content, dest=result_file)
            if not pisa_status.err:
                sys.exit(0)
    except ImportError:
        pass

    # Tenta gerar usando pdfkit / wkhtmltopdf
    try:
        import pdfkit
        pdfkit.from_string(html_content, args.saida)
        sys.exit(0)
    except ImportError:
        pass

    # Tenta usar a biblioteca reportlab se as de HTML falharem
    try:
        from reportlab.lib.pagesizes import letter
        from reportlab.pdfgen import canvas
        
        c = canvas.Canvas(args.saida, pagesize=letter)
        width, height = letter
        
        # Desenha rodapé
        c.setFont("Helvetica-Bold", 7)
        c.setFillColorRGB(0.42, 0.42, 0.42)
        txt_footer = args.header
        if args.slot_label:
            txt_footer += f" [{args.slot_label}]"
        c.drawCentredString(width / 2.0, 30, txt_footer)
        
        # Desenha texto da cifra
        c.setFont("Courier", 10)
        c.setFillColorRGB(0.1, 0.1, 0.1)
        y = height - 50
        for line in conteudo.split('\n'):
            c.drawString(50, y, line)
            y -= 14
            if y < 60:
                c.showPage()
                y = height - 50
                # Redesenha rodapé na nova página
                c.setFont("Helvetica-Bold", 7)
                c.setFillColorRGB(0.42, 0.42, 0.42)
                c.drawCentredString(width / 2.0, 30, txt_footer)
                c.setFont("Courier", 10)
                c.setFillColorRGB(0.1, 0.1, 0.1)
        c.save()
        sys.exit(0)
    except ImportError:
        pass

    # Fallback extremo caso nenhuma biblioteca de PDF esteja instalada (grava como html no arquivo de saída
    # para que os comandos seguintes no local não crasharem, mas avisa o console)
    with open(args.saida, 'w', encoding='utf-8') as f:
        f.write(html_content)
    print("Aviso: Nenhuma biblioteca de PDF em Python instalada. Gravado arquivo de texto HTML.")

if __name__ == '__main__':
    main()
