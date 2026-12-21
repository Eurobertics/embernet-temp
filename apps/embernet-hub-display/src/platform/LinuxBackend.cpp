#include "platform/LinuxBackend.hpp"

#include <lvgl.h>

#include <stdexcept>

namespace embernet::platform {

LinuxBackend::LinuxBackend(
    const std::string& displayDevice,
    const std::string& inputDevice
)
    : display_{lv_linux_fbdev_create()}
    , touch_{nullptr}
{
    if (display_ == nullptr) {
        throw std::runtime_error{"Linux framebuffer display could not be created"};
    }
    if (lv_linux_fbdev_set_file(display_, displayDevice.c_str()) != LV_RESULT_OK) {
        throw std::runtime_error{"Framebuffer could not be opened: " + displayDevice};
    }
    lv_linux_fbdev_set_force_refresh(display_, true);

    if (!inputDevice.empty()) {
        touch_ = lv_evdev_create(LV_INDEV_TYPE_POINTER, inputDevice.c_str());
        if (touch_ == nullptr) {
            throw std::runtime_error{"Touch input could not be opened: " + inputDevice};
        }
        lv_indev_set_display(touch_, display_);
    }
}

bool LinuxBackend::isRunning() const
{
    return lv_display_get_next(nullptr) != nullptr;
}

} // namespace embernet::platform
