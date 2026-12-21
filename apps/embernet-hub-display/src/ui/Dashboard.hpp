#pragma once

#include "application/DashboardSnapshot.hpp"

#include <cstdint>

struct _lv_event_t;
struct _lv_obj_t;
struct _lv_timer_t;
struct _lv_chart_series_t;

namespace embernet::application {
class DataWorker;
}

namespace embernet::ui {

class Dashboard final {
public:
    explicit Dashboard(application::DataWorker& dataWorker);
    ~Dashboard();

    Dashboard(const Dashboard&) = delete;
    Dashboard& operator=(const Dashboard&) = delete;

private:
    enum class Page {
        home,
        details,
    };

    static void update(_lv_timer_t* timer);
    static void navigateHome(_lv_event_t* event);
    static void navigateDetails(_lv_event_t* event);

    void setPage(Page page);
    void applySnapshot(const application::DashboardSnapshot& snapshot);
    void updateClock();
    void updateHome(const application::DashboardSnapshot& snapshot);
    void updateDetails(const application::DashboardSnapshot& snapshot);

    application::DataWorker& dataWorker_;
    std::uint64_t revision_{0};
    Page page_{Page::home};
    _lv_obj_t* clockLabel_{nullptr};
    _lv_obj_t* connectionLabel_{nullptr};
    _lv_obj_t* homeButton_{nullptr};
    _lv_obj_t* detailsButton_{nullptr};
    _lv_obj_t* homePage_{nullptr};
    _lv_obj_t* detailsPage_{nullptr};
    _lv_obj_t* currentValueLabel_{nullptr};
    _lv_obj_t* chartStartLabel_{nullptr};
    _lv_obj_t* chartEndLabel_{nullptr};
    _lv_obj_t* rangeLabel_{nullptr};
    _lv_obj_t* yMaximumLabel_{nullptr};
    _lv_obj_t* yMiddleLabel_{nullptr};
    _lv_obj_t* yMinimumLabel_{nullptr};
    _lv_obj_t* chart_{nullptr};
    _lv_chart_series_t* series_{nullptr};
    _lv_obj_t* analysisLabels_[2]{nullptr, nullptr};
    _lv_timer_t* timer_{nullptr};
};

} // namespace embernet::ui
