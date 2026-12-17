import type { ResolvedTourChoice, ResolvedTourStep, WalkthroughLocale } from './types';

const PHRASE_REPLACEMENTS: Array<[RegExp, string]> = [
    [/\bHello there!\s*Kuya Xiam here\./gi, 'Kamusta! Kuya Xiam here.'],
    [/\bHi!\s*Kuya Xiam here\./gi, 'Kamusta! Kuya Xiam here.'],
    [/\bHello!\s*Kuya Xiam here\./gi, 'Kamusta! Kuya Xiam here.'],
    [/\bKumusta!/gi, 'Kamusta!'],
    [/\bWelcome to\b/gi, 'Welcome sa'],
    [/\bBefore you start\b/gi, 'Bago ka mag-start'],
    [/\bBefore you submit\b/gi, 'Bago ka mag-submit'],
    [/\bBefore you save\b/gi, 'Bago mag-save'],
    [/\bBefore you\b/gi, 'Bago ka'],
    [/\bOnce you finish\b/gi, 'Kapag tapos ka na'],
    [/\bOnce you submit\b/gi, 'Kapag na-submit na'],
    [/\bOnce everything looks good\b/gi, 'Kapag okay na lahat'],
    [/\bOnce you\b/gi, 'Kapag nakapag-'],
    [/\bIf anything looks off\b/gi, 'Kung may kailangang ayusin'],
    [/\bIf you need help\b/gi, 'Kung kailangan mo ng help'],
    [/\bYou can always\b/gi, 'Pwede mo laging'],
    [/\bYou can use this\b/gi, 'Pwede mong gamitin ang'],
    [/\bYou can\b/gi, 'Pwede mong'],
    [/\bMake sure that\b/gi, 'Siguraduhin na'],
    [/\bMake sure to\b/gi, 'Siguraduhin na i-'],
    [/\bMake sure\b/gi, 'Siguraduhin na'],
    [/\bStart by\b/gi, 'Magsimula sa pag-'],
    [/\bUse this section to\b/gi, 'Gamitin ang section na ito para'],
    [/\bUse this panel to\b/gi, 'Gamitin ang panel na ito para'],
    [/\bUse this tab to\b/gi, 'Gamitin ang tab na ito para'],
    [/\bUse these filters to\b/gi, 'Gamitin ang filters na ito para'],
    [/\bUse these controls to\b/gi, 'Gamitin ang controls na ito para'],
    [/\bUse the\b/gi, 'Gamitin ang'],
    [/\bThis section shows\b/gi, 'Dito makikita ang'],
    [/\bThis section lists\b/gi, 'Dito naka-list ang'],
    [/\bThis page lets you\b/gi, 'Sa page na ito, pwede mong'],
    [/\bThis page shows\b/gi, 'Ipinapakita sa page na ito ang'],
    [/\bThis guide only explains visible workflow steps and never changes records or submits forms for you\./gi, 'Guide lang ito sa mga visible steps at hindi nagba-bago ng records or nagsu-submit ng forms para sa iyo.'],
    [/\bThis walkthrough only guides you on screen and never changes records or saves anything on its own\./gi, 'Guide lang ang walkthrough na ito sa screen at hindi kailanman nagba-bago ng records or nagse-save mag-isa.'],
    [/\bThis guide never records decisions, sends messages, or opens encounters\./gi, 'Guide lang ito—hindi ito nagre-record ng decisions, nagsesend ng messages, or nagbubukas ng encounters.'],
    [/\bThis guide only points out\b/gi, 'Ipinapakita lang ng guide na ito ang'],
    [/\bClick\b/g, 'I-click ang'],
    [/\bSelect\b/g, 'Piliin ang'],
    [/\bReview\b/g, 'I-review ang'],
    [/\bVerify\b/g, 'I-verify ang'],
    [/\bCheck\b/g, 'I-check ang'],
    [/\bInspect\b/g, 'Tingnan ang'],
    [/\bSwitch between\b/gi, 'Mag-switch between'],
    [/\bCompare\b/gi, 'I-compare ang'],
    [/\bin this workspace\b/gi, 'sa workspace na ito'],
    [/\bon this page\b/gi, 'sa page na ito'],
    [/\bfor this academic cycle\b/gi, 'para sa academic cycle na ito'],
    [/\bfor your account\b/gi, 'para sa account mo'],
    [/\bwithin authorized scope\b/gi, 'sa loob ng authorized scope mo'],
    [/\bbefore continuing\b/gi, 'bago magpatuloy'],
    [/\bwhen ready\b/gi, 'kapag ready na'],
    [/\bwithout leaving\b/gi, 'nang hindi umaalis sa'],
];

const TITLE_REPLACEMENTS: Array<[RegExp, string]> = [
    [/^Welcome to (.+)$/i, 'Kamusta! Welcome sa $1'],
    [/^Review (.+)$/i, 'I-review ang $1'],
    [/^Check (.+)$/i, 'I-check ang $1'],
    [/^Select (.+)$/i, 'Piliin ang $1'],
    [/^Track (.+)$/i, 'I-track ang $1'],
    [/^Compare (.+)$/i, 'I-compare ang $1'],
    [/^Export (.+)$/i, 'I-export ang $1'],
    [/^Manage (.+)$/i, 'I-manage ang $1'],
    [/^Step (\d+): (.+)$/i, 'Step $1: $2'],
];

/**
 * Convert walkthrough English phrasing into modern, conversational Taglish
 * ("ast-sde100" vibe — keeping real UI labels & technical terms natural and readable,
 * avoiding deep/archaic Tagalog words).
 */
export function toModernTaglishText(raw: string): string {
    let out = raw.trim();
    if (!out) return out;
    for (const [pattern, replacement] of PHRASE_REPLACEMENTS) {
        out = out.replace(pattern, replacement);
    }
    return out.replace(/\s{2,}/g, ' ').replace(/\bi-\s+/gi, 'i-').trim();
}

export function toModernTaglishTitle(raw: string): string {
    let out = raw.trim();
    if (!out) return out;
    for (const [pattern, replacement] of TITLE_REPLACEMENTS) {
        if (pattern.test(out)) {
            out = out.replace(pattern, replacement);
            break;
        }
    }
    return out;
}

export function localizeStepTitle(
    step: ResolvedTourStep,
    locale: WalkthroughLocale,
): string {
    if (locale === 'fil') {
        return step.titleFil?.trim() || toModernTaglishTitle(step.title);
    }
    return step.title;
}

export function localizeStepText(
    step: ResolvedTourStep,
    locale: WalkthroughLocale,
): string {
    if (locale === 'fil') {
        return step.textFil?.trim() || toModernTaglishText(step.text);
    }
    return step.text;
}

export function localizeStepNarration(
    step: ResolvedTourStep,
    locale: WalkthroughLocale,
): string {
    if (locale === 'fil') {
        return (
            step.narrationTextFil?.trim()
            || step.textFil?.trim()
            || toModernTaglishText(step.narrationText ?? step.text)
        );
    }
    return step.narrationText?.trim() || step.text;
}

export function localizeChoiceLabel(
    choice: ResolvedTourChoice,
    locale: WalkthroughLocale,
): string {
    if (locale === 'fil') {
        return choice.labelFil?.trim() || choice.label;
    }
    return choice.label;
}
