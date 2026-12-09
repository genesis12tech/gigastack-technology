import { referenceStateShots } from "../pages/state-shots";
import { STATES } from "../pages/states";

// Baselines for the designed empty states: the reference's ?empty=1 lists.
referenceStateShots(STATES.filter((s) => s.emptyRun));
