#pragma once

#include "application/DashboardSnapshot.hpp"
#include "application/EmberNetApi.hpp"

#include <chrono>
#include <condition_variable>
#include <cstdint>
#include <mutex>
#include <thread>

namespace embernet::application {

class DataWorker final {
public:
    DataWorker(EmberNetApi api, std::chrono::seconds pollInterval);
    ~DataWorker();

    DataWorker(const DataWorker&) = delete;
    DataWorker& operator=(const DataWorker&) = delete;

    [[nodiscard]] bool readIfChanged(
        std::uint64_t& revision,
        DashboardSnapshot& snapshot
    ) const;

private:
    void run();

    EmberNetApi api_;
    std::chrono::seconds pollInterval_;
    mutable std::mutex snapshotMutex_;
    DashboardSnapshot snapshot_;
    std::uint64_t revision_{0};
    std::mutex waitMutex_;
    std::condition_variable waitCondition_;
    bool stopping_{false};
    std::thread thread_;
};

} // namespace embernet::application
