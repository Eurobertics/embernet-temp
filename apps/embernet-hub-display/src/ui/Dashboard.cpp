#include "ui/Dashboard.hpp"

#include "application/DataWorker.hpp"

#include <lvgl.h>

#include <algorithm>
#include <chrono>
#include <cmath>
#include <cstdio>
#include <ctime>
#include <string>

namespace {

constexpr auto background = 0x070B12;
constexpr auto surface = 0x101722;
constexpr auto surfaceActive = 0x173042;
constexpr auto textPrimary = 0xF3F7FA;
constexpr auto textSecondary = 0x91A0B4;
constexpr auto accent = 0x35D4FF;
constexpr auto success = 0x48E09B;
constexpr auto warning = 0xFFC857;
constexpr auto error = 0xFF667A;

lv_obj_t* createLabel(
    lv_obj_t* parent,
    const char* text,
    const lv_font_t* font,
    const std::uint32_t color
)
{
    auto* label = lv_label_create(parent);
    lv_label_set_text(label, text);
    lv_obj_set_style_text_font(label, font, LV_PART_MAIN);
    lv_obj_set_style_text_color(label, lv_color_hex(color), LV_PART_MAIN);
    return label;
}

lv_obj_t* createNavigationButton(lv_obj_t* parent, const char* text)
{
    auto* button = lv_button_create(parent);
    lv_obj_set_size(button, 96, 40);
    lv_obj_set_style_radius(button, 8, LV_PART_MAIN);
    lv_obj_set_style_border_width(button, 0, LV_PART_MAIN);
    lv_obj_set_style_bg_color(button, lv_color_hex(surface), LV_PART_MAIN);

    auto* label = createLabel(button, text, &lv_font_montserrat_14, textPrimary);
    lv_obj_center(label);
    return button;
}

lv_obj_t* createAxisLabel(lv_obj_t* parent)
{
    auto* label = createLabel(parent, "--.-", &lv_font_montserrat_14, textSecondary);
    lv_obj_set_width(label, 44);
    lv_obj_set_style_text_align(label, LV_TEXT_ALIGN_RIGHT, LV_PART_MAIN);
    return label;
}

std::string shortTimestamp(const std::string& timestamp)
{
    if (timestamp.size() < 16) {
        return timestamp;
    }
    return timestamp.substr(8, 2) + "." + timestamp.substr(5, 2) + "." +
        timestamp.substr(0, 4) + " " + timestamp.substr(11, 5);
}

std::string chartTimestamp(const std::chrono::system_clock::time_point timestamp)
{
    const auto time = std::chrono::system_clock::to_time_t(timestamp);
    std::tm local{};
    localtime_r(&time, &local);

    char buffer[32]{};
    std::strftime(buffer, sizeof(buffer), "%d.%m. %H:%M", &local);
    return buffer;
}

std::string analysisText(const embernet::application::Analysis& analysis)
{
    auto anomalies = std::string{"Keine"};
    if (!analysis.anomalies.empty()) {
        anomalies.clear();
        for (const auto& entry : analysis.anomalies) {
            if (!anomalies.empty()) {
                anomalies += '\n';
            }
            anomalies += "- " + entry;
        }
    }

    return "STATUS  " + analysis.status +
        "\nZEITRAUM  " + shortTimestamp(analysis.periodFrom) + " - " +
        shortTimestamp(analysis.periodTo) +
        "\nMODELL  " + analysis.model +
        "\n\nSUMMARY\n" + analysis.summary +
        "\n\nANOMALIEN\n" + anomalies;
}

} // namespace

namespace embernet::ui {

Dashboard::Dashboard(application::DataWorker& dataWorker)
    : dataWorker_{dataWorker}
{
    auto* screen = lv_screen_active();
    lv_obj_set_style_bg_color(screen, lv_color_hex(background), LV_PART_MAIN);
    lv_obj_set_style_bg_opa(screen, LV_OPA_COVER, LV_PART_MAIN);
    lv_obj_set_style_pad_all(screen, 20, LV_PART_MAIN);

    auto* title = createLabel(screen, "EMBERNET", &lv_font_montserrat_20, textPrimary);
    lv_obj_align(title, LV_ALIGN_TOP_LEFT, 0, 7);

    clockLabel_ = createLabel(screen, "--.--.----  --:--", &lv_font_montserrat_16, textSecondary);
    lv_obj_align(clockLabel_, LV_ALIGN_TOP_MID, 0, 9);

    homeButton_ = createNavigationButton(screen, LV_SYMBOL_HOME "  HOME");
    lv_obj_align(homeButton_, LV_ALIGN_TOP_RIGHT, -104, 0);
    lv_obj_add_event_cb(homeButton_, navigateHome, LV_EVENT_CLICKED, this);

    detailsButton_ = createNavigationButton(screen, LV_SYMBOL_LIST "  DETAILS");
    lv_obj_align(detailsButton_, LV_ALIGN_TOP_RIGHT, 0, 0);
    lv_obj_add_event_cb(detailsButton_, navigateDetails, LV_EVENT_CLICKED, this);

    connectionLabel_ = createLabel(screen, "VERBINDE ...", &lv_font_montserrat_14, warning);
    lv_obj_align(connectionLabel_, LV_ALIGN_BOTTOM_RIGHT, 0, 0);

    homePage_ = lv_obj_create(screen);
    lv_obj_set_size(homePage_, 760, 375);
    lv_obj_align(homePage_, LV_ALIGN_TOP_MID, 0, 55);
    lv_obj_set_style_bg_opa(homePage_, LV_OPA_TRANSP, LV_PART_MAIN);
    lv_obj_set_style_border_width(homePage_, 0, LV_PART_MAIN);
    lv_obj_set_style_pad_all(homePage_, 0, LV_PART_MAIN);

    auto* chartTitle = createLabel(
        homePage_,
        "TEMPERATUR - LETZTE 400 MESSWERTE",
        &lv_font_montserrat_14,
        textSecondary
    );
    lv_obj_align(chartTitle, LV_ALIGN_TOP_LEFT, 0, 6);

    currentValueLabel_ = createLabel(homePage_, "--.- °C", &lv_font_montserrat_28, textPrimary);
    lv_obj_align(currentValueLabel_, LV_ALIGN_TOP_RIGHT, 0, 0);

    chart_ = lv_chart_create(homePage_);
    lv_obj_set_size(chart_, 708, 270);
    lv_obj_align(chart_, LV_ALIGN_TOP_RIGHT, 0, 46);
    lv_obj_set_style_bg_color(chart_, lv_color_hex(surface), LV_PART_MAIN);
    lv_obj_set_style_bg_opa(chart_, LV_OPA_COVER, LV_PART_MAIN);
    lv_obj_set_style_border_width(chart_, 0, LV_PART_MAIN);
    lv_obj_set_style_radius(chart_, 12, LV_PART_MAIN);
    lv_obj_set_style_pad_all(chart_, 16, LV_PART_MAIN);
    lv_obj_set_style_line_color(chart_, lv_color_hex(0x273142), LV_PART_MAIN);
    lv_obj_set_style_line_opa(chart_, LV_OPA_50, LV_PART_MAIN);
    lv_obj_set_style_line_width(chart_, 3, LV_PART_ITEMS);
    lv_obj_set_style_size(chart_, 0, 0, LV_PART_INDICATOR);
    lv_chart_set_type(chart_, LV_CHART_TYPE_LINE);
    lv_chart_set_point_count(chart_, application::temperaturePointLimit);
    lv_chart_set_range(chart_, LV_CHART_AXIS_PRIMARY_Y, 0, 40);
    lv_chart_set_div_line_count(chart_, 5, 10);
    series_ = lv_chart_add_series(chart_, lv_color_hex(accent), LV_CHART_AXIS_PRIMARY_Y);
    lv_chart_set_all_value(chart_, series_, LV_CHART_POINT_NONE);

    yMaximumLabel_ = createAxisLabel(homePage_);
    lv_obj_align_to(yMaximumLabel_, chart_, LV_ALIGN_OUT_LEFT_TOP, -8, 4);

    yMiddleLabel_ = createAxisLabel(homePage_);
    lv_obj_align_to(yMiddleLabel_, chart_, LV_ALIGN_OUT_LEFT_MID, -8, 0);

    yMinimumLabel_ = createAxisLabel(homePage_);
    lv_obj_align_to(yMinimumLabel_, chart_, LV_ALIGN_OUT_LEFT_BOTTOM, -8, -4);

    chartStartLabel_ = createLabel(homePage_, "--.--. --:--", &lv_font_montserrat_14, textSecondary);
    lv_obj_align_to(chartStartLabel_, chart_, LV_ALIGN_OUT_BOTTOM_LEFT, 0, 8);

    chartEndLabel_ = createLabel(homePage_, "--.--. --:--", &lv_font_montserrat_14, textSecondary);
    lv_obj_align_to(chartEndLabel_, chart_, LV_ALIGN_OUT_BOTTOM_RIGHT, 0, 8);

    rangeLabel_ = createLabel(homePage_, "Noch keine Messwerte", &lv_font_montserrat_14, textSecondary);
    lv_obj_align_to(rangeLabel_, chart_, LV_ALIGN_OUT_BOTTOM_MID, 0, 8);

    detailsPage_ = lv_obj_create(screen);
    lv_obj_set_size(detailsPage_, 760, 375);
    lv_obj_align(detailsPage_, LV_ALIGN_TOP_MID, 0, 55);
    lv_obj_set_style_bg_opa(detailsPage_, LV_OPA_TRANSP, LV_PART_MAIN);
    lv_obj_set_style_border_width(detailsPage_, 0, LV_PART_MAIN);
    lv_obj_set_style_pad_all(detailsPage_, 0, LV_PART_MAIN);
    lv_obj_set_flex_flow(detailsPage_, LV_FLEX_FLOW_COLUMN);
    lv_obj_set_flex_align(detailsPage_, LV_FLEX_ALIGN_START, LV_FLEX_ALIGN_START, LV_FLEX_ALIGN_START);

    for (auto*& label : analysisLabels_) {
        auto* card = lv_obj_create(detailsPage_);
        lv_obj_set_width(card, 760);
        lv_obj_set_height(card, 178);
        lv_obj_set_style_bg_color(card, lv_color_hex(surface), LV_PART_MAIN);
        lv_obj_set_style_bg_opa(card, LV_OPA_COVER, LV_PART_MAIN);
        lv_obj_set_style_border_width(card, 0, LV_PART_MAIN);
        lv_obj_set_style_radius(card, 10, LV_PART_MAIN);
        lv_obj_set_style_pad_all(card, 12, LV_PART_MAIN);

        label = createLabel(card, "Noch keine Analyse geladen", &lv_font_montserrat_14, textSecondary);
        lv_obj_set_width(label, 730);
        lv_label_set_long_mode(label, LV_LABEL_LONG_WRAP);
    }

    setPage(Page::home);
    updateClock();
    timer_ = lv_timer_create(update, 1000, this);
}

Dashboard::~Dashboard()
{
    if (timer_ != nullptr) {
        lv_timer_delete(timer_);
    }
}

void Dashboard::update(lv_timer_t* timer)
{
    auto* dashboard = static_cast<Dashboard*>(lv_timer_get_user_data(timer));
    dashboard->updateClock();

    application::DashboardSnapshot snapshot;
    if (dashboard->dataWorker_.readIfChanged(dashboard->revision_, snapshot)) {
        dashboard->applySnapshot(snapshot);
    }
}

void Dashboard::navigateHome(lv_event_t* event)
{
    static_cast<Dashboard*>(lv_event_get_user_data(event))->setPage(Page::home);
}

void Dashboard::navigateDetails(lv_event_t* event)
{
    static_cast<Dashboard*>(lv_event_get_user_data(event))->setPage(Page::details);
}

void Dashboard::setPage(const Page page)
{
    page_ = page;
    if (page_ == Page::home) {
        lv_obj_remove_flag(homePage_, LV_OBJ_FLAG_HIDDEN);
        lv_obj_add_flag(detailsPage_, LV_OBJ_FLAG_HIDDEN);
    } else {
        lv_obj_add_flag(homePage_, LV_OBJ_FLAG_HIDDEN);
        lv_obj_remove_flag(detailsPage_, LV_OBJ_FLAG_HIDDEN);
    }

    lv_obj_set_style_bg_color(
        homeButton_,
        lv_color_hex(page_ == Page::home ? surfaceActive : surface),
        LV_PART_MAIN
    );
    lv_obj_set_style_bg_color(
        detailsButton_,
        lv_color_hex(page_ == Page::details ? surfaceActive : surface),
        LV_PART_MAIN
    );
}

void Dashboard::applySnapshot(const application::DashboardSnapshot& snapshot)
{
    if (!snapshot.error.empty()) {
        lv_label_set_text_fmt(connectionLabel_, "API-FEHLER: %.48s", snapshot.error.c_str());
        lv_obj_set_style_text_color(connectionLabel_, lv_color_hex(error), LV_PART_MAIN);
        return;
    }

    lv_label_set_text(connectionLabel_, LV_SYMBOL_REFRESH "  AKTUELL");
    lv_obj_set_style_text_color(connectionLabel_, lv_color_hex(success), LV_PART_MAIN);
    updateHome(snapshot);
    updateDetails(snapshot);
}

void Dashboard::updateClock()
{
    const auto now = std::chrono::system_clock::now();
    const auto time = std::chrono::system_clock::to_time_t(now);
    std::tm local{};
    localtime_r(&time, &local);

    char buffer[32]{};
    std::strftime(buffer, sizeof(buffer), "%d.%m.%Y  %H:%M", &local);
    lv_label_set_text(clockLabel_, buffer);
}

void Dashboard::updateHome(const application::DashboardSnapshot& snapshot)
{
    lv_chart_set_all_value(chart_, series_, LV_CHART_POINT_NONE);
    if (snapshot.temperatures.empty()) {
        lv_label_set_text(currentValueLabel_, "--.- °C");
        lv_label_set_text(yMaximumLabel_, "--.-");
        lv_label_set_text(yMiddleLabel_, "--.-");
        lv_label_set_text(yMinimumLabel_, "--.-");
        lv_label_set_text(chartStartLabel_, "--.--. --:--");
        lv_label_set_text(chartEndLabel_, "--.--. --:--");
        lv_label_set_text(rangeLabel_, "Keine Temperaturdaten vorhanden");
        return;
    }

    const auto [minimum, maximum] = std::ranges::minmax(
        snapshot.temperatures,
        {},
        &application::TemperaturePoint::valueCelsius
    );
    const auto lower = static_cast<std::int32_t>(std::floor(minimum.valueCelsius)) - 2;
    const auto upper = static_cast<std::int32_t>(std::ceil(maximum.valueCelsius)) + 2;
    lv_chart_set_range(
        chart_,
        LV_CHART_AXIS_PRIMARY_Y,
        lower * 10,
        std::max(lower + 4, upper) * 10
    );
    const auto axisUpper = std::max(lower + 4, upper);
    const auto axisMiddle = (static_cast<double>(lower) + axisUpper) / 2.0;

    char axisValue[24]{};
    std::snprintf(axisValue, sizeof(axisValue), "%.1f", static_cast<double>(axisUpper));
    lv_label_set_text(yMaximumLabel_, axisValue);
    std::snprintf(axisValue, sizeof(axisValue), "%.1f", axisMiddle);
    lv_label_set_text(yMiddleLabel_, axisValue);
    std::snprintf(axisValue, sizeof(axisValue), "%.1f", static_cast<double>(lower));
    lv_label_set_text(yMinimumLabel_, axisValue);

    for (const auto& point : snapshot.temperatures) {
        lv_chart_set_next_value(
            chart_,
            series_,
            static_cast<std::int32_t>(std::lround(point.valueCelsius * 10.0))
        );
    }

    const auto latest = snapshot.temperatures.back().valueCelsius;
    char currentValue[32]{};
    std::snprintf(currentValue, sizeof(currentValue), "%.1f °C", latest);
    lv_label_set_text(currentValueLabel_, currentValue);

    const auto start = chartTimestamp(snapshot.temperatures.front().measuredAt);
    const auto end = chartTimestamp(snapshot.temperatures.back().measuredAt);
    lv_label_set_text(chartStartLabel_, start.c_str());
    lv_label_set_text(chartEndLabel_, end.c_str());

    char range[96]{};
    std::snprintf(
        range,
        sizeof(range),
        "MIN %.1f °C   MAX %.1f °C",
        minimum.valueCelsius,
        maximum.valueCelsius
    );
    lv_label_set_text(rangeLabel_, range);
    lv_chart_refresh(chart_);
}

void Dashboard::updateDetails(const application::DashboardSnapshot& snapshot)
{
    for (std::size_t index = 0; index < 2; ++index) {
        if (index < snapshot.analyses.size()) {
            const auto text = analysisText(snapshot.analyses[index]);
            lv_label_set_text(analysisLabels_[index], text.c_str());
        } else {
            lv_label_set_text(analysisLabels_[index], "Keine weitere Analyse vorhanden");
        }
    }
}

} // namespace embernet::ui
