import { appStateShots } from "../pages/state-shots";
import { STATES } from "../pages/states";

// W4 gate: /case-studies and /insights with nothing published, against the reference's empty states.
appStateShots(STATES.filter((s) => s.emptyRun));
