// Leesbare namen voor de waarden die de API teruggeeft.
// Houd deze gelijk aan VacancyType, WorkMode, CompanyType en ApplicationStatus in de api.
// (Opleidingsniveaus en technieken komen uit de API zelf, die zijn beheerbaar.)

// Keurmerk: goud = gecontroleerd in de laatste 14 dagen, zilver = in de laatste 30 dagen
export const VERIFICATION_LEVELS = {
  gold: 'Goud',
  silver: 'Zilver',
};

export const TRAVEL_MODES = {
  transit: { label: 'OV', icon: 'bi-train-front' },
  bicycle: { label: 'Fiets', icon: 'bi-bicycle' },
  car: { label: 'Auto', icon: 'bi-car-front' },
};

// Redenen om te melden, per soort (gelijk houden aan ReportReason::for() in de api)
export const REPORT_REASONS = {
  company: {
    company_gone: 'Bedrijf bestaat niet meer',
    incorrect_info: 'Gegevens kloppen niet',
    bad_treatment: 'Slecht behandeld (stage of sollicitatie)',
    discrimination: 'Discriminatie of intimidatie',
    scam: 'Nep of oplichting',
    other: 'Anders',
  },
  vacancy: {
    vacancy_gone: 'Vacature bestaat niet meer',
    incorrect_info: 'Gegevens kloppen niet',
    bad_treatment: 'Slecht behandeld (stage of sollicitatie)',
    discrimination: 'Discriminatie of intimidatie',
    scam: 'Nep of oplichting',
    other: 'Anders',
  },
};

export const VACANCY_TYPES = {
  work_placement: 'Meewerkstage',
  graduation: 'Afstudeerstage',
};

export const START_PERIODS = {
  september: 'September',
  februari: 'Februari',
};

export const WORK_MODES = {
  on_site: 'Op locatie',
  hybrid: 'Hybride',
  remote: 'Remote',
};

// Gelijk houden aan CompanyType in de api
export const COMPANY_TYPES = {
  software_company: 'Softwarebedrijf',
  it_department: 'Bedrijf met IT-afdeling',
};

export const STATUSES = {
  saved: 'Bewaard',
  applied: 'Gesolliciteerd',
  interview: 'Gesprek',
  accepted: 'Aangenomen',
  rejected: 'Afgewezen',
};
