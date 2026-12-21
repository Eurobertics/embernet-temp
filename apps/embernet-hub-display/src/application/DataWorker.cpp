#include "application/DataWorker.hpp"

#include <exception>
#include <utility>

namespace embernet::application {

DataWorker::DataWorker(EmberNetApi api, const std::chrono::seconds pollInterval)
    : api_{std::move(api)}
    , pollInterval_{pollInterval}
    , thread_{&DataWorker::run, this}
{
}

DataWorker::~DataWorker()
{
    {
        const std::scoped_lock lock{waitMutex_};
        stopping_ = true;
    }
    waitCondition_.notify_all();
    if (thread_.joinable()) {
        thread_.join();
    }
}

bool DataWorker::readIfChanged(
    std::uint64_t& revision,
    DashboardSnapshot& snapshot
) const
{
    const std::scoped_lock lock{snapshotMutex_};
    if (revision == revision_) {
        return false;
    }

    revision = revision_;
    snapshot = snapshot_;
    return true;
}

void DataWorker::run()
{
    while (true) {
        DashboardSnapshot next;
        try {
            next = api_.fetchDashboard();
        } catch (const std::exception& error) {
            next.fetchedAt = std::chrono::system_clock::now();
            next.error = error.what();
        }

        {
            const std::scoped_lock lock{snapshotMutex_};
            snapshot_ = std::move(next);
            ++revision_;
        }

        std::unique_lock lock{waitMutex_};
        if (waitCondition_.wait_for(lock, pollInterval_, [this] { return stopping_; })) {
            return;
        }
    }
}

} // namespace embernet::application
