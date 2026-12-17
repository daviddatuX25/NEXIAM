import type { TourDefinition, XiamKnowledgeContext } from '../types';
import { resolveCommunicationsGuide } from '../communications-guides';

export function buildXiamKnowledgeTour(context?: Readonly<XiamKnowledgeContext>): TourDefinition {
    return resolveCommunicationsGuide('Knowledge/Index', '/communications/faqs', context)!;
}

export const xiamKnowledgeTour = buildXiamKnowledgeTour;
