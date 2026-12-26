/**
 * RG Boosting — Admin Background Jobs Mock Data Source.
 *
 * FRONTEND-ONLY MOCK DATA:
 * No cron integration, background workers, database queries, or live API calls.
 * Timestamps are generated relative to the current time so relative labels and
 * Date Range Filters (Today, Last 7 Days, Last 30 Days) stay realistic.
 *
 * Structured as a replaceable read-only data adapter for future backend APIs.
 */
(() => {
  "use strict";

  const MINUTE = 60 * 1000;
  const HOUR = 60 * MINUTE;
  const DAY = 24 * HOUR;

  const JOB_HEALTH_META = Object.freeze({
    healthy: {
      key: "healthy",
      label: "Healthy",
      badgeClass: "abj-health-healthy",
      icon: "CircleCheck",
      summary: "Recent executions completed normally and the job is operating as expected.",
    },
    attention_required: {
      key: "attention_required",
      label: "Attention Required",
      badgeClass: "abj-health-attention",
      icon: "TriangleAlert",
      summary: "Recent executions finished with partial errors or intermittent failures. Review error details before issues escalate.",
    },
    failing: {
      key: "failing",
      label: "Failing",
      badgeClass: "abj-health-failing",
      icon: "CircleX",
      summary: "Consecutive recent executions failed. Investigation of the underlying trigger or provider response is required.",
    },
    never_run: {
      key: "never_run",
      label: "Never Run",
      badgeClass: "abj-health-never",
      icon: "Clock",
      summary: "No execution has been recorded for this job yet.",
    },
  });

  const RESULT_META = Object.freeze({
    completed: {
      key: "completed",
      label: "Completed",
      badgeClass: "abj-result-completed",
      icon: "CheckCircle2",
      summary: "All eligible records in this run were processed without errors.",
    },
    completed_with_errors: {
      key: "completed_with_errors",
      label: "Completed with Errors",
      badgeClass: "abj-result-partial",
      icon: "AlertCircle",
      summary: "The execution finished, but one or more items failed during processing.",
    },
    failed: {
      key: "failed",
      label: "Failed",
      badgeClass: "abj-result-failed",
      icon: "XCircle",
      summary: "The execution could not complete successfully. A single failed run does not automatically mark the job as Failing.",
    },
  });

  function isoOffset(nowMs, offsetMs) {
    return new Date(nowMs - offsetMs).toISOString();
  }

  function isoAhead(nowMs, offsetMs) {
    return new Date(nowMs + offsetMs).toISOString();
  }

  function buildMockDataset() {
    const now = Date.now();

    /**
     * Initial job definitions.
     * Note: "Automatic Order Submission" is event/queue-driven and intentionally
     * has no fixed schedule or nextExecutionAt timestamp.
     * "Automatic Status Synchronization" runs on a 5-minute mockup schedule.
     */
    const jobs = [
      {
        id: "auto-order-submission",
        name: "Automatic Order Submission",
        shortDescription: "Processes eligible customer orders.",
        description:
          "Monitors the order queue and submits newly eligible customer orders to the assigned service provider automatically when payment and validation checks pass.",
        jobType: "Event-driven / Queue-driven",
        triggerMode: "Triggered automatically when eligible customer orders enter the submission queue",
        schedule: null,
        healthStatus: "healthy",
        healthReason:
          "Latest executions completed normally. One earlier isolated failure did not affect overall job health.",
        nextExecutionAt: null,
        nextExecutionNote: "No fixed schedule — triggered on demand when orders become eligible.",
      },
      {
        id: "auto-status-sync",
        name: "Automatic Status Synchronization",
        shortDescription: "Periodically checks eligible customer orders for updated provider statuses.",
        description:
          "Polls upstream provider endpoints on a recurring schedule to pull updated delivery progress, start counts, and completion statuses for active customer orders.",
        jobType: "Scheduled (Cron Job)",
        triggerMode: "Recurring schedule every 5 minutes",
        schedule: "Every 5 minutes",
        healthStatus: "attention_required",
        healthReason:
          "Recent runs completed with partial errors caused by intermittent provider timeouts. Not marked as Failing because valid orders continue syncing.",
        nextExecutionAt: isoAhead(now, 3 * MINUTE + 20 * 1000),
        nextExecutionNote: "Next scheduled cycle based on the 5-minute mockup interval.",
      },
    ];

    /**
     * Execution history records ordered newest first after construction.
     * Every record strictly satisfies:
     *   - processed === successful + failed
     *   - completedAt === startedAt + durationMs
     *   - result === "completed" => failed === 0
     *   - result === "completed_with_errors" => successful > 0 && failed > 0
     *   - result === "failed" => successful === 0
     */
    const rawExecutions = [
      // Today — recent runs
      {
        id: "EXE-20261226-1020",
        jobId: "auto-status-sync",
        startedOffsetMs: 2 * MINUTE,
        durationMs: 14820,
        processed: 42,
        successful: 39,
        failed: 3,
        result: "completed_with_errors",
        errorMessage: "Provider timeout while fetching status for 3 orders.",
        failureDetails: {
          errorCode: "PROVIDER_TIMEOUT",
          triggerSource: "Scheduled (Every 5 minutes)",
          affectedItems: ["#RG-20485", "#RG-20479", "#RG-20468"],
          context:
            "Upstream status endpoint exceeded the 8s timeout threshold on batch #2. Remaining 39 orders synchronized normally.",
        },
      },
      {
        id: "EXE-20261226-1019",
        jobId: "auto-order-submission",
        startedOffsetMs: 9 * MINUTE,
        durationMs: 4260,
        processed: 6,
        successful: 6,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261226-1018",
        jobId: "auto-status-sync",
        startedOffsetMs: 12 * MINUTE,
        durationMs: 11430,
        processed: 40,
        successful: 40,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261226-1017",
        jobId: "auto-order-submission",
        startedOffsetMs: 28 * MINUTE,
        durationMs: 3180,
        processed: 4,
        successful: 4,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261226-1016",
        jobId: "auto-status-sync",
        startedOffsetMs: 47 * MINUTE,
        durationMs: 16240,
        processed: 38,
        successful: 36,
        failed: 2,
        result: "completed_with_errors",
        errorMessage: "Received HTTP 429 rate-limit response for 2 status lookups.",
        failureDetails: {
          errorCode: "RATE_LIMITED",
          triggerSource: "Scheduled (Every 5 minutes)",
          affectedItems: ["#RG-20471", "#RG-20464"],
          context:
            "Provider returned HTTP 429 (Too Many Requests) during the final batch. Those orders remain queued for the next sync cycle.",
        },
      },
      {
        id: "EXE-20261226-1015",
        jobId: "auto-order-submission",
        startedOffsetMs: 2 * HOUR + 15 * MINUTE,
        durationMs: 5640,
        processed: 9,
        successful: 9,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261226-1014",
        jobId: "auto-status-sync",
        startedOffsetMs: 3 * HOUR + 40 * MINUTE,
        durationMs: 9850,
        processed: 35,
        successful: 35,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      // Yesterday / Last 7 Days
      {
        id: "EXE-20261225-1013",
        jobId: "auto-order-submission",
        startedOffsetMs: 1 * DAY + 1 * HOUR,
        durationMs: 7490,
        processed: 11,
        successful: 11,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261225-1012",
        jobId: "auto-status-sync",
        startedOffsetMs: 1 * DAY + 3 * HOUR + 20 * MINUTE,
        durationMs: 19310,
        processed: 29,
        successful: 0,
        failed: 29,
        result: "failed",
        errorMessage: "Unable to connect to provider status API (503 Service Unavailable).",
        failureDetails: {
          errorCode: "UPSTREAM_UNAVAILABLE",
          triggerSource: "Scheduled (Every 5 minutes)",
          affectedItems: ["All 29 active orders in cycle"],
          context:
            "Primary provider returned HTTP 503 during scheduled maintenance window. No order records were altered during this run.",
        },
      },
      {
        id: "EXE-20261224-1011",
        jobId: "auto-order-submission",
        startedOffsetMs: 2 * DAY + 2 * HOUR,
        durationMs: 4920,
        processed: 7,
        successful: 7,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261224-1010",
        jobId: "auto-status-sync",
        startedOffsetMs: 2 * DAY + 5 * HOUR + 10 * MINUTE,
        durationMs: 12180,
        processed: 46,
        successful: 45,
        failed: 1,
        result: "completed_with_errors",
        errorMessage: "Malformed status payload returned for order #RG-20439.",
        failureDetails: {
          errorCode: "INVALID_RESPONSE",
          triggerSource: "Scheduled (Every 5 minutes)",
          affectedItems: ["#RG-20439"],
          context:
            "Expected numeric remains field in status response, received null. Order status was left unchanged pending next cycle.",
        },
      },
      {
        id: "EXE-20261223-1009",
        jobId: "auto-order-submission",
        startedOffsetMs: 3 * DAY + 4 * HOUR,
        durationMs: 6320,
        processed: 8,
        successful: 8,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261222-1008",
        jobId: "auto-status-sync",
        startedOffsetMs: 4 * DAY + 1 * HOUR + 45 * MINUTE,
        durationMs: 10870,
        processed: 51,
        successful: 51,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261221-1007",
        jobId: "auto-order-submission",
        startedOffsetMs: 5 * DAY + 6 * HOUR,
        durationMs: 3890,
        processed: 5,
        successful: 5,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      // Older (Last 30 Days)
      {
        id: "EXE-20261217-1006",
        jobId: "auto-order-submission",
        startedOffsetMs: 9 * DAY + 2 * HOUR,
        durationMs: 8420,
        processed: 3,
        successful: 0,
        failed: 3,
        result: "failed",
        errorMessage: "Order submission aborted: temporary provider authentication failure.",
        failureDetails: {
          errorCode: "PROVIDER_AUTH_ERROR",
          triggerSource: "Order Queue Event",
          affectedItems: ["#RG-20392", "#RG-20391", "#RG-20390"],
          context:
            "Isolated credential rotation mismatch caused all 3 queued orders in this batch to fail submission. Subsequent runs succeeded normally.",
        },
      },
      {
        id: "EXE-20261216-1005",
        jobId: "auto-status-sync",
        startedOffsetMs: 10 * DAY + 4 * HOUR,
        durationMs: 13200,
        processed: 48,
        successful: 48,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261212-1004",
        jobId: "auto-order-submission",
        startedOffsetMs: 14 * DAY + 1 * HOUR,
        durationMs: 4110,
        processed: 10,
        successful: 10,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261209-1003",
        jobId: "auto-status-sync",
        startedOffsetMs: 17 * DAY + 5 * HOUR,
        durationMs: 10440,
        processed: 37,
        successful: 37,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261204-1002",
        jobId: "auto-order-submission",
        startedOffsetMs: 22 * DAY + 3 * HOUR,
        durationMs: 5280,
        processed: 12,
        successful: 12,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
      {
        id: "EXE-20261201-1001",
        jobId: "auto-status-sync",
        startedOffsetMs: 25 * DAY + 2 * HOUR,
        durationMs: 11920,
        processed: 44,
        successful: 44,
        failed: 0,
        result: "completed",
        errorMessage: null,
        failureDetails: null,
      },
    ];

    const jobMap = new Map(jobs.map((job) => [job.id, job]));

    const executions = rawExecutions
      .map((item) => {
        const startMs = now - item.startedOffsetMs;
        const job = jobMap.get(item.jobId);
        return {
          id: item.id,
          jobId: item.jobId,
          jobName: job ? job.name : item.jobId,
          startedAt: new Date(startMs).toISOString(),
          completedAt: new Date(startMs + item.durationMs).toISOString(),
          durationMs: item.durationMs,
          processed: item.processed,
          successful: item.successful,
          failed: item.failed,
          result: item.result,
          errorMessage: item.errorMessage,
          failureDetails: item.failureDetails,
        };
      })
      .sort((a, b) => Date.parse(b.startedAt) - Date.parse(a.startedAt));

    return {
      jobs,
      executions,
      generatedAt: isoOffset(now, 0),
    };
  }

  /**
   * Simulates an asynchronous read-only fetch. Supports optional ?state= demo modes
   * (loading, empty, error) so UI states can be verified without fake backend controls.
   */
  function load(options = {}) {
    const mode = options.mode || "ready";
    const delayMs = Number.isFinite(options.delayMs) ? options.delayMs : 280;

    return new Promise((resolve, reject) => {
      if (mode === "loading") {
        // Intentionally remain unresolved in explicit skeleton preview mode.
        return;
      }

      window.setTimeout(() => {
        if (mode === "error") {
          reject(new Error("Simulated monitoring data unavailability."));
          return;
        }
        if (mode === "empty") {
          resolve({
            jobs: [],
            executions: [],
            generatedAt: new Date().toISOString(),
          });
          return;
        }
        resolve(buildMockDataset());
      }, delayMs);
    });
  }

  window.RGAdminBackgroundJobsSource = Object.freeze({
    isPreview: true,
    healthMeta: JOB_HEALTH_META,
    resultMeta: RESULT_META,
    load,
  });
})();
