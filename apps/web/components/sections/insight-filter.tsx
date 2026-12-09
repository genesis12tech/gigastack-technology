"use client";

import type { InsightSummary, InsightTopic } from "@gigastack/api-client";
import { usePathname, useSearchParams } from "next/navigation";
import { useRef, useState, type MouseEvent } from "react";
import { Chip, Chips, Container, Section } from "@/components/ui";
import { filterStatus, INSIGHT_FILTER_COPY, topicFromParam, type TopicChoice, type TopicLabels } from "@/lib/insight-filter";
import { InsightSummaryCard } from "./cards";
import { Grid3 } from "./primitives";

export type InsightFilterProps = {
  items: InsightSummary[];
  topics: InsightTopic[];
  labels: TopicLabels;
  filterLabel: string;
  allTopicsLabel: string;
};

/**
 * The insights list with the reference's topic chips (FR-W05): the chips are links to ?topic=x, a click
 * filters in place and rewrites the URL (history.replaceState, as the reference script does), and the
 * #filter-status line announces the count. Cards outside the topic stay in the page, hidden.
 * `choice` is fixed in the server-rendered fallback (the page's Suspense), which shows every card.
 */
export function InsightFilterView({
  items,
  topics,
  labels,
  filterLabel,
  allTopicsLabel,
  choice,
  onChoose,
}: InsightFilterProps & { choice: TopicChoice; onChoose?: (choice: TopicChoice, focusFirst?: boolean) => void }) {
  const pathname = usePathname();
  const firstChip = useRef<HTMLAnchorElement>(null);
  const shown = items.filter((item) => choice === "all" || item.topic === choice);
  const chips: { value: TopicChoice; label: string }[] = [
    { value: "all", label: allTopicsLabel },
    ...topics.map((t) => ({ value: t, label: labels[t] })),
  ];
  const choose = (value: TopicChoice, focusFirst = false) => (event: MouseEvent) => {
    if (!onChoose) return;
    event.preventDefault();
    onChoose(value, focusFirst);
    if (focusFirst) firstChip.current?.focus();
  };
  return (
    <>
      <Section>
        <Container>
          <Chips role="group" aria-label={filterLabel}>
            {chips.map((chip, i) => {
              const on = chip.value === choice;
              return (
                <Chip
                  key={chip.value}
                  ref={i === 0 ? firstChip : undefined}
                  href={chip.value === "all" ? pathname : `${pathname}?topic=${chip.value}`}
                  data-topic={chip.value}
                  selected={on}
                  aria-current={on ? "true" : undefined}
                  scroll={false}
                  onClick={choose(chip.value)}
                >
                  {chip.label}
                </Chip>
              );
            })}
          </Chips>
        </Container>
      </Section>
      <Section id="insight-list">
        <Container>
          <p className="sr-only" id="filter-status" role="status" aria-live="polite">
            {filterStatus(shown.length, choice, labels)}
          </p>
          <Grid3>
            {items.map((item) => (
              <InsightSummaryCard
                key={item.slug}
                card={item}
                topic={item.topic}
                hidden={choice !== "all" && item.topic !== choice}
              />
            ))}
          </Grid3>
          {shown.length === 0 && (
            <p className="mt-6 text-text-secondary">
              {INSIGHT_FILTER_COPY.none}{" "}
              <a href={pathname} className="text-primary font-semibold" onClick={choose("all", true)}>
                {INSIGHT_FILTER_COPY.showAll}
              </a>
            </p>
          )}
        </Container>
      </Section>
    </>
  );
}

/** The filter, reading its topic from ?topic= once the page is in the browser. */
export function InsightFilter(props: InsightFilterProps) {
  const params = useSearchParams();
  const pathname = usePathname();
  const fromUrl = topicFromParam(params.get("topic"), props.topics);
  // A chip click holds until the URL names another topic (back/forward, a link to another ?topic=).
  const [picked, setPicked] = useState<{ from: TopicChoice; choice: TopicChoice } | null>(null);
  const choice = picked && picked.from === fromUrl ? picked.choice : fromUrl;
  const onChoose = (value: TopicChoice) => {
    setPicked({ from: fromUrl, choice: value });
    try {
      window.history.replaceState(null, "", value === "all" ? pathname : `?topic=${value}`);
    } catch {
      // A browser that refuses history writes still filters.
    }
  };
  return <InsightFilterView {...props} choice={choice} onChoose={onChoose} />;
}
