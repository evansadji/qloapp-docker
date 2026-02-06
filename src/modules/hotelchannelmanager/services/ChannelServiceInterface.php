<?php
/**
 * 2023-2025 Your Company
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 */

interface ChannelServiceInterface
{
    /**
     * Test connection to the channel API
     *
     * @return bool
     */
    public function testConnection();

    /**
     * Get list of hotels from channel
     *
     * @return array
     */
    public function getHotels();

    /**
     * Get list of room types from channel
     *
     * @param string $hotelId
     * @return array
     */
    public function getRoomTypes($hotelId);

    /**
     * Get room rates and availability
     *
     * @param string $hotelId
     * @param string $roomTypeId
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getRoomRatesAndAvailability($hotelId, $roomTypeId, $startDate, $endDate);

    /**
     * Update room rates
     *
     * @param string $hotelId
     * @param string $roomTypeId
     * @param array $rates Array of dates and rates
     * @return bool
     */
    public function updateRates($hotelId, $roomTypeId, $rates);

    /**
     * Update room availability
     *
     * @param string $hotelId
     * @param string $roomTypeId
     * @param array $availability Array of dates and available rooms
     * @return bool
     */
    public function updateAvailability($hotelId, $roomTypeId, $availability);

    /**
     * Create or update booking
     *
     * @param array $bookingData
     * @return string|false Booking ID or false on failure
     */
    public function createBooking($bookingData);

    /**
     * Cancel booking
     *
     * @param string $bookingId
     * @return bool
     */
    public function cancelBooking($bookingId);

    /**
     * Get booking details
     *
     * @param string $bookingId
     * @return array|false
     */
    public function getBooking($bookingId);

    /**
     * Get channel name
     *
     * @return string
     */
    public function getChannelName();

    /**
     * Get last error message
     *
     * @return string
     */
    public function getLastError();
}
