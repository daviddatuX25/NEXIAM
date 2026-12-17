#!/usr/bin/env python3
"""Align ICAT Word fields to the immutable official PDF's native point geometry.

Run from any directory. Only derived DOCX XML changes; artwork/source bytes stay
untouched. Coordinates are visible text starts/baselines, not VML inset guesses.
"""
from pathlib import Path
from copy import deepcopy
import re
import zipfile
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]
TEMPLATES = ROOT / 'resources/templates/01_registrar'
NS = {
    'w': 'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'wp': 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing',
    'a': 'http://schemas.openxmlformats.org/drawingml/2006/main',
    'wps': 'http://schemas.microsoft.com/office/word/2010/wordprocessingShape',
    'v': 'urn:schemas-microsoft-com:vml',
}
for prefix, uri in NS.items():
    ET.register_namespace(prefix, uri)

# x, first baseline, usable width, line count, font points, alignment.
# Fill rules measured from the source PDF; inline values share label baselines.
LAYOUT = {
    'last_name': (180.05, 153.74, 141.74, 1, 8, 'left'),
    'first_name': (180.05, 163.58, 141.74, 1, 8, 'left'),
    'middle_name': (193.25, 174.50, 128.54, 1, 8, 'left'),
    'age': (151.61, 184.70, 11.28, 1, 8, 'center'),
    'sex_male': (193.61, 184.88, 13.68, 1, 8, 'center'),
    'sex_female': (251.21, 184.88, 13.68, 1, 8, 'center'),
    'birth_month': (180.05, 194.90, 55.32, 1, 8, 'center'),
    'birth_day': (252.05, 194.90, 26.54, 1, 8, 'center'),
    'birth_year': (295.27, 194.90, 40.92, 1, 8, 'center'),
    'lrn': (396.07, 184.70, 112.58, 1, 8, 'left'),
    'contact_email_top': (396.07, 194.90, 112.58, 1, 7.5, 'left'),
    'place_of_birth': (194.45, 215.30, 314.21, 1, 8, 'left'),
    'permanent_address': (165.65, 235.93, 343.01, 1, 8, 'left'),
    'citizenship': (180.05, 258.65, 55.32, 1, 8, 'left'),
    'religion': (295.27, 258.65, 84.12, 1, 8, 'left'),
    'contact_phone': (180.05, 269.69, 84.12, 1, 8, 'left'),
    'contact_email': (324.07, 269.69, 184.58, 1, 7.5, 'left'),
    'cultural_minority_no': (251.21, 247.61, 13.68, 1, 8, 'center'),
    'cultural_minority_yes': (294.43, 247.61, 13.68, 1, 8, 'center'),
    'cultural_minority_specify': (410.00, 247.61, 98.65, 1, 8, 'left'),
    'shs_school_name': (165.65, 302.17, 242.54, 1, 8, 'left'),
    'shs_school_address': (208.85, 313.85, 199.34, 1, 8, 'left'),
    'shs_completion_month_year': (424.90, 302.17, 83.76, 1, 8, 'left'),
    'prior_school_name': (223.25, 335.29, 184.94, 1, 8, 'left'),
    'prior_school_address': (223.25, 346.97, 184.94, 1, 8, 'left'),
    'prior_attended_month_year': (424.90, 335.29, 83.76, 1, 8, 'left'),
    'campus_sta_maria': (150.41, 368.45, 13.68, 1, 8, 'center'),
    'campus_narvacan': (150.41, 379.49, 13.68, 1, 8, 'center'),
    'campus_santiago': (236.81, 368.45, 13.68, 1, 8, 'center'),
    'campus_main': (236.81, 379.49, 13.68, 1, 8, 'center'),
    'campus_tagudin': (308.83, 368.45, 13.68, 1, 8, 'center'),
    'campus_cervantes': (308.83, 379.49, 13.68, 1, 8, 'center'),
    'campus_candon': (380.83, 368.45, 13.68, 1, 8, 'center'),
    'first_choice': (223.25, 402.19, 55.34, 2, 7.5, 'left'),
    'second_choice': (324.07, 402.19, 40.92, 2, 7.5, 'left'),
    'application_number': (396.43, 128.00, 111.50, 1, 8, 'center'),
    'application_number_permit': (213.89, 550.39, 185.51, 1, 8, 'left'),
    'applicant_name': (136.85, 595.62, 170.54, 2, 8, 'left'),
    'permit_statement': (165.89, 620.10, 252.00, 2, 7.5, 'left'),
    'exam_campus': (208.85, 706.18, 98.54, 1, 8, 'left'),
    'exam_room': (223.25, 717.70, 84.14, 1, 8, 'left'),
    'exam_date': (396.07, 706.18, 112.58, 1, 8, 'left'),
    'exam_am': (352.03, 716.74, 14.04, 1, 8, 'center'),
    'exam_pm': (438.46, 716.74, 14.04, 1, 8, 'center'),
    'exam_interval': (324.07, 730.20, 184.58, 1, 7.5, 'center'),
}


def element(prefix, name, attributes=None, text=None):
    node = ET.Element(f'{{{NS[prefix]}}}{name}', attributes or {})
    node.text = text
    return node


def append(parent, prefix, name, attributes=None, text=None):
    node = element(prefix, name, attributes, text)
    parent.append(node)
    return node


def anchored_shape(name, index, x, y, width, height):
    drawing = element('w', 'drawing')
    anchor = append(drawing, 'wp', 'anchor', {
        'distT': '0', 'distB': '0', 'distL': '0', 'distR': '0',
        'simplePos': '0', 'relativeHeight': str(index), 'behindDoc': '0',
        'locked': '1', 'layoutInCell': '0', 'allowOverlap': '1',
    })
    append(anchor, 'wp', 'simplePos', {'x': '0', 'y': '0'})
    for direction, value in [('H', x), ('V', y)]:
        append(append(anchor, 'wp', f'position{direction}', {'relativeFrom': 'page'}),
               'wp', 'posOffset', text=str(round(value * 12700)))
    extent = {'cx': str(round(width * 12700)), 'cy': str(round(height * 12700))}
    append(anchor, 'wp', 'extent', extent)
    append(anchor, 'wp', 'effectExtent', {'l': '0', 't': '0', 'r': '0', 'b': '0'})
    append(anchor, 'wp', 'wrapNone')
    append(anchor, 'wp', 'docPr', {'id': str(index), 'name': name})
    append(anchor, 'wp', 'cNvGraphicFramePr')
    wsp = append(append(append(anchor, 'a', 'graphic'), 'a', 'graphicData', {'uri': NS['wps']}), 'wps', 'wsp')
    append(wsp, 'wps', 'cNvSpPr', {'txBox': '1'})
    properties = append(wsp, 'wps', 'spPr')
    transform = append(properties, 'a', 'xfrm')
    append(transform, 'a', 'off', {'x': '0', 'y': '0'})
    append(transform, 'a', 'ext', extent)
    append(append(properties, 'a', 'prstGeom', {'prst': 'rect'}), 'a', 'avLst')
    append(properties, 'a', 'noFill')
    append(append(properties, 'a', 'ln'), 'a', 'noFill')
    return drawing, wsp


def aligned_drawing(name, paragraph, index, shift):
    x, baseline, width, lines, font, alignment = LAYOUT[name]
    line_height = 11.04 if name == 'applicant_name' else font + 1
    # Real Word-filler/LibreOffice zero-inset probe: baseline = top + 7.25pt
    # at 8pt with 9pt exact lines; line-height adjustment preserves that metric.
    baseline_offset = font * 0.8 + (line_height - font) * 0.85
    top = baseline - baseline_offset - shift
    height = line_height * lines
    drawing, wsp = anchored_shape(f'icat_{name}', index, x, top, width, height)
    content = append(append(wsp, 'wps', 'txbx'), 'w', 'txbxContent')
    paragraph = deepcopy(paragraph)
    ppr = paragraph.find('w:pPr', NS)
    if ppr is None:
        ppr = element('w', 'pPr')
        paragraph.insert(0, ppr)
    for old in list(ppr):
        ppr.remove(old)
    append(ppr, 'w', 'spacing', {
        f'{{{NS["w"]}}}before': '0', f'{{{NS["w"]}}}after': '0',
        f'{{{NS["w"]}}}line': str(round(line_height * 20)),
        f'{{{NS["w"]}}}lineRule': 'exact',
    })
    append(ppr, 'w', 'jc', {f'{{{NS["w"]}}}val': alignment})
    for run in paragraph.findall('w:r', NS):
        rpr = run.find('w:rPr', NS)
        if rpr is None:
            rpr = element('w', 'rPr')
            run.insert(0, rpr)
        fonts = rpr.find('w:rFonts', NS)
        if fonts is not None:
            fonts.set(f'{{{NS["w"]}}}ascii', 'DejaVu Sans')
            fonts.set(f'{{{NS["w"]}}}hAnsi', 'DejaVu Sans')
        size = rpr.find('w:sz', NS)
        if size is None:
            size = append(rpr, 'w', 'sz')
        size.set(f'{{{NS["w"]}}}val', str(round(font * 2)))
    content.append(paragraph)
    body = append(wsp, 'wps', 'bodyPr', {
        'rot': '0', 'spcFirstLastPara': '0', 'vertOverflow': 'clip',
        'horzOverflow': 'clip', 'vert': 'horz', 'wrap': 'square',
        'lIns': '0', 'tIns': '0', 'rIns': '0', 'bIns': '0',
        'anchor': 'b' if name == 'permit_statement' else 't', 'anchorCtr': '0',
    })
    append(body, 'a', 'noAutofit')
    return drawing


def placeholder_paragraph(name):
    paragraph = element('w', 'p')
    run = append(paragraph, 'w', 'r')
    properties = append(run, 'w', 'rPr')
    append(properties, 'w', 'rFonts', {
        f'{{{NS["w"]}}}ascii': 'DejaVu Sans', f'{{{NS["w"]}}}hAnsi': 'DejaVu Sans',
    })
    append(run, 'w', 't', text='{{' + name + '}}')
    return paragraph


def photo_holder(name, index, y, height, shift):
    drawing, shape = anchored_shape(name, index, 425.14, y - shift, 83.28, height)
    drawing.find('.//wp:docPr', NS).set('descr', 'Optional passport photo image-fill slot; physical-affix instructions remain when empty.')
    shape.find('wps:cNvSpPr', NS).set('txBox', '0')
    append(shape, 'wps', 'bodyPr', {
        'lIns': '0', 'tIns': '0', 'rIns': '0', 'bIns': '0',
        'anchor': 'ctr', 'vertOverflow': 'clip', 'horzOverflow': 'clip',
    })
    return drawing


def align(path, shift):
    with zipfile.ZipFile(path) as source:
        entries = [(info, source.read(info.filename)) for info in source.infolist()]
    xml = next(data for info, data in entries if info.filename == 'word/document.xml')
    declarations = dict(re.findall(rb'xmlns:([\w]+)="([^"]+)"', xml.split(b'>', 2)[1]))
    root = ET.fromstring(xml)
    parents = {child: parent for parent in root.iter() for child in parent}
    retired = {'received_by', 'received_date', 'testing_personnel'}
    additions = {'shs_school_address', 'shs_completion_month_year', 'prior_school_address', 'prior_attended_month_year', 'cultural_minority_no', 'cultural_minority_yes', 'cultural_minority_specify'}
    paragraphs = {}
    originals = []
    owner = None
    for drawing in root.findall('.//w:drawing', NS):
        doc_pr = drawing.find('.//wp:docPr', NS)
        name = '' if doc_pr is None else doc_pr.get('name', '')
        if name.startswith('icat_'):
            key = name[5:]
            if key in paragraphs:
                raise ValueError(f'Duplicate ICAT field {key} in {path}')
            paragraphs[key] = drawing.find('.//w:txbxContent/w:p', NS)
            originals.append(drawing)
            if owner is None:
                owner = parents[drawing]
        elif name in {'passport_photo_form_1a', 'passport_photo_form_1b'}:
            originals.append(drawing)
    expected = {name for name, data in LAYOUT.items() if shift == 0 or data[1] > shift}
    if owner is None or set(paragraphs) - expected - retired or expected - set(paragraphs) - additions:
        raise ValueError(f'Unexpected or missing ICAT fields in {path}')
    for old in originals:
        parents[old].remove(old)
    for index, name in enumerate((name for name in LAYOUT if name in expected), 100):
        paragraph = paragraphs.get(name)
        if paragraph is None:
            if name not in additions:
                raise ValueError(f'Missing paragraph for {name} in {path}')
            paragraph = placeholder_paragraph(name)
        owner.append(aligned_drawing(name, paragraph, index, shift))
    if shift == 0:
        owner.append(photo_holder('passport_photo_form_1a', 300, 16.56, 76.82, shift))
    owner.append(photo_holder('passport_photo_form_1b', 301, 556.03, 74.55, shift))
    updated = ET.tostring(root, encoding='utf-8', xml_declaration=True)
    root_end = updated.index(b'>', updated.index(b'<w:document'))
    for prefix, uri in declarations.items():
        if b'xmlns:' + prefix + b'=' not in updated[:root_end]:
            declaration = b' xmlns:' + prefix + b'="' + uri + b'"'
            updated = updated[:root_end] + declaration + updated[root_end:]
            root_end += len(declaration)
    with zipfile.ZipFile(path, 'w') as output:
        for info, data in entries:
            output.writestr(info, updated if info.filename == 'word/document.xml' else data)
    print(f'{path.name}: aligned {len(expected)} scalar fields; preserved empty passport-photo slots')


if __name__ == '__main__':
    align(TEMPLATES / 'icat-form-1a-1b.docx', 0)
    align(TEMPLATES / 'icat-form-1b-permit.docx', 472)
