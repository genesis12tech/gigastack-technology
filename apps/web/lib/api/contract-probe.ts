// Contract probe (typecheck only). `pnpm --filter @gigastack/web typecheck` compiles this file, so a
// change in packages/contracts that the web app cannot consume fails here first. It is not a page or
// route (lib/ is outside app/) and it only has type imports and type exports, so nothing reaches the
// bundle at runtime.
import type { createApiClient, GetSubServiceResponse } from '@gigastack/api-client';

/** The client factory the web app will call. */
export type ContractProbeClient = ReturnType<typeof createApiClient>;

/** A generated response type, narrowed to the sub-service work card (FR-A04). */
export type ContractProbeWorkCard = Extract<GetSubServiceResponse['sections'][number], { type: 'work' }>['caseStudy'];
