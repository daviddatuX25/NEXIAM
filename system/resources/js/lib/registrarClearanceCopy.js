export const SIS_CLEARANCE_FIELDS = [
    ['lrn', 'LRN'],
    ['last_name', 'Last'],
    ['first_name', 'First'],
    ['middle_name', 'Middle'],
    ['suffix', 'Suffix'],
    ['birthdate', 'DOB'],
    ['sex', 'Sex'],
    ['cleared_program_code', 'Program'],
    ['clearance_date', 'Date'],
];

export function sisClearanceRow(card) {
    return SIS_CLEARANCE_FIELDS.map(([key]) => card?.[key] == null
        ? ''
        : String(card[key]).replace(/[\t\r\n\u2028\u2029]+/g, ' ')).join('\t');
}
